<?php

declare(strict_types=1);

namespace Mangati\Inter;

use Mangati\Financial\Clock\SystemClock;
use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Http\HttpTransport;
use Mangati\Financial\Token\AccessToken;
use Mangati\Financial\Token\InMemoryTokenStore;
use Mangati\Financial\Token\TokenStoreInterface;
use Mangati\Financial\Util\Data;
use Mangati\Inter\Dto\Cobranca;
use Mangati\Inter\Dto\Credenciais;
use Mangati\Inter\Dto\NovaCobranca;
use Mangati\Inter\Types\Ambiente;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * API Cobrança (boleto com Pix) v3 do Inter, com OAuth2 sobre mTLS.
 *
 * O Inter permite poucos pedidos de token por minuto, e cada um dura uma
 * hora: com mais de um processo, use um TokenStoreInterface compartilhado.
 *
 * @see https://developers.inter.co/references/cobranca-bolepix
 */
final class InterClient
{
    private const PROVIDER = 'Inter';
    private const TOKEN_PATH = '/oauth/v2/token';
    private const COBRANCAS_PATH = '/cobranca/v3/cobrancas';
    private const WEBHOOK_PATH = self::COBRANCAS_PATH . '/webhook';
    private const SCOPES = 'boleto-cobranca.read boleto-cobranca.write';
    private const TOKEN_MARGIN_SECONDS = 60;
    private const HTTP_NOT_FOUND = 404;

    private readonly HttpTransport $http;
    private readonly TokenStoreInterface $tokens;
    private readonly string $tokenKey;

    public function __construct(
        HttpClientInterface $httpClient,
        private readonly Credenciais $credenciais,
        private readonly Ambiente $ambiente = Ambiente::PRODUCAO,
        ?TokenStoreInterface $tokens = null,
        private readonly ClockInterface $clock = new SystemClock(),
    ) {
        $this->http = new HttpTransport($httpClient, self::PROVIDER, self::errorOf(...));
        $this->tokens = $tokens ?? new InMemoryTokenStore($clock);
        $this->tokenKey = 'inter_' . hash('sha256', implode("\n", [
            $ambiente->value,
            $credenciais->clientId,
            $credenciais->clientSecret,
        ]));
    }

    /**
     * A emissão termina depois: enquanto isso, a situação é EM_PROCESSAMENTO.
     *
     * @return string o codigoSolicitacao
     * @throws ApiException
     */
    public function emitirCobranca(NovaCobranca $cobranca): string
    {
        $body = $this->json('POST', self::COBRANCAS_PATH, ['json' => $cobranca->toArray()]);

        return Data::string($body, 'codigoSolicitacao')
            ?? throw $this->http->invalid('a resposta não tem o código da cobrança');
    }

    /** @throws ApiException */
    public function consultarCobranca(string $codigoSolicitacao): Cobranca
    {
        return Cobranca::fromArray($codigoSolicitacao, $this->json('GET', self::pathOf($codigoSolicitacao)));
    }

    /**
     * @return string o conteúdo do PDF
     * @throws ApiException
     */
    public function baixarPdf(string $codigoSolicitacao): string
    {
        $body = $this->json('GET', self::pathOf($codigoSolicitacao) . '/pdf');
        $pdf = base64_decode(Data::string($body, 'pdf') ?? '', true);

        return false !== $pdf && '' !== $pdf ? $pdf : throw $this->http->invalid('a resposta não tem o PDF');
    }

    /**
     * @param string $motivo até 50 caracteres
     * @throws ApiException
     */
    public function cancelarCobranca(string $codigoSolicitacao, string $motivo): void
    {
        $this->json('POST', self::pathOf($codigoSolicitacao) . '/cancelar', [
            'json' => ['motivoCancelamento' => $motivo],
        ]);
    }

    /**
     * Cadastra a URL avisada das cobranças pagas, canceladas e expiradas, ou troca a que já existe.
     *
     * @throws ApiException
     */
    public function cadastrarWebhook(string $url): void
    {
        $this->json('PUT', self::WEBHOOK_PATH, ['json' => ['webhookUrl' => $url]]);
    }

    /**
     * @return string|null a URL cadastrada
     * @throws ApiException
     */
    public function consultarWebhook(): ?string
    {
        try {
            return Data::string($this->json('GET', self::WEBHOOK_PATH), 'webhookUrl');
        } catch (ApiException $e) {
            return self::HTTP_NOT_FOUND === $e->statusCode ? null : throw $e;
        }
    }

    /** @throws ApiException */
    public function removerWebhook(): void
    {
        $this->json('DELETE', self::WEBHOOK_PATH);
    }

    private static function pathOf(string $codigoSolicitacao): string
    {
        return self::COBRANCAS_PATH . '/' . rawurlencode($codigoSolicitacao);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<mixed>
     */
    private function json(string $method, string $path, array $options = []): array
    {
        $options['auth_bearer'] = $this->tokens->get($this->tokenKey, $this->newToken(...))->value;
        if (null !== $this->credenciais->contaCorrente) {
            $options['headers'] = ['x-conta-corrente' => $this->credenciais->contaCorrente];
        }

        return $this->http->json($method, $this->ambiente->apiUrl() . $path, $options + $this->certificate());
    }

    /** @return array<string, string> */
    private function certificate(): array
    {
        return [
            'local_cert' => $this->credenciais->certificado,
            'local_pk' => $this->credenciais->chavePrivada,
        ];
    }

    private function newToken(): AccessToken
    {
        try {
            $body = $this->http->json('POST', $this->ambiente->apiUrl() . self::TOKEN_PATH, [
                'body' => [
                    'client_id' => $this->credenciais->clientId,
                    'client_secret' => $this->credenciais->clientSecret,
                    'grant_type' => 'client_credentials',
                    'scope' => self::SCOPES,
                ],
            ] + $this->certificate());
        } catch (ApiException $e) {
            throw $e->asCertain(); // nada foi pedido ainda além do token
        }
        $token = Data::string($body, 'access_token') ?? throw new ApiException(
            self::PROVIDER,
            'a resposta não tem o token de acesso',
        );
        $seconds = is_numeric($body['expires_in'] ?? null) ? (int) $body['expires_in'] : 0;

        return new AccessToken($token, $this->clock->now()->modify(
            sprintf('+%d seconds', max(0, $seconds - self::TOKEN_MARGIN_SECONDS)),
        ));
    }

    /** @param array<mixed> $body problem+json, com as violações de cada campo */
    private static function errorOf(array $body): ?string
    {
        $messages = [Data::string($body, 'detail') ?? Data::string($body, 'title')];
        foreach (Data::object($body, 'violacoes') as $violacao) {
            $razao = is_array($violacao) ? Data::string($violacao, 'razao') : null;
            if (null !== $razao) {
                $messages[] = sprintf('%s (%s)', $razao, Data::string($violacao, 'propriedade') ?? '?');
            }
        }
        $messages = array_filter($messages);

        return [] === $messages ? null : implode(' ', $messages);
    }
}
