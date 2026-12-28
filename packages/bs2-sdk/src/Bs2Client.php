<?php

declare(strict_types=1);

namespace Mangati\Bs2;

use DateTimeInterface;
use Mangati\Bs2\Dto\Boleto;
use Mangati\Bs2\Dto\Credenciais;
use Mangati\Bs2\Dto\NovoBoleto;
use Mangati\Bs2\Types\Ambiente;
use Mangati\Financial\Clock\SystemClock;
use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Http\HttpTransport;
use Mangati\Financial\Token\AccessToken;
use Mangati\Financial\Token\InMemoryTokenStore;
use Mangati\Financial\Token\TokenStoreInterface;
use Mangati\Financial\Util\Data;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * API de Boleto Híbrido do BS2.
 *
 * Um token novo invalida o anterior: com mais de um processo, use um
 * TokenStoreInterface compartilhado. Um token recusado é trocado uma vez.
 *
 * @see https://devs.bs2.com/docs/boleto_hibrido
 */
final class Bs2Client
{
    private const PROVIDER = 'BS2';
    private const TOKEN_PATH = '/auth/oauth/v2/token';
    private const BOLETOS_PATH = '/pj/apibanking/forintegration/v1/boletos-hibridos';
    private const TOKEN_MARGIN_SECONDS = 30;
    private const DATE_FORMAT = 'Y-m-d';
    private const PDF_SIGNATURE = '%PDF';
    private const HTTP_UNAUTHORIZED = 401;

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
        $this->tokenKey = 'bs2_' . hash('sha256', implode("\n", [
            $ambiente->value,
            $credenciais->clientId,
            $credenciais->clientSecret,
            $credenciais->scope,
        ]));
    }

    /**
     * Se a exceção tiver isUncertain, o boleto pode ter sido emitido: procure
     * por ele com encontrarBoleto() antes de emitir de novo.
     *
     * @return string o id do boleto
     * @throws ApiException
     */
    public function emitirBoleto(NovoBoleto $boleto): string
    {
        $body = $this->json('POST', self::BOLETOS_PATH, ['json' => $boleto->toArray()]);

        return Data::string($body, 'boletoHibridoId')
            ?? throw $this->http->invalid('a resposta não tem o id do boleto');
    }

    /** @throws ApiException */
    public function consultarBoleto(string $id): Boleto
    {
        return Boleto::fromArray($id, $this->json('GET', self::pathOf($id)));
    }

    /**
     * Procura o boleto com $seuNumero criado entre os dois dias.
     *
     * @return string|null o id do boleto
     * @throws ApiException
     */
    public function encontrarBoleto(string $seuNumero, DateTimeInterface $inicio, DateTimeInterface $fim): ?string
    {
        $boletos = $this->json('GET', self::BOLETOS_PATH, ['query' => [
            'SeuNumero' => $seuNumero,
            'DataInicio' => $inicio->format(self::DATE_FORMAT),
            'DataFim' => $fim->format(self::DATE_FORMAT),
        ]]);
        foreach ($boletos as $boleto) {
            if (!is_array($boleto) || $seuNumero !== Data::string($boleto, 'seuNumero')) {
                continue;
            }
            $id = Data::string($boleto, 'id');
            if (null !== $id) {
                return $id;
            }
        }

        return null;
    }

    /**
     * O PDF só existe depois que o boleto é registrado.
     *
     * @return string o conteúdo do PDF
     * @throws ApiException
     */
    public function baixarPdf(string $id): string
    {
        $content = trim($this->request('GET', self::pathOf($id) . '/pdf'));
        if (str_starts_with($content, self::PDF_SIGNATURE)) {
            return $content;
        }
        // em base64, puro ou como uma string JSON
        $decoded = json_decode($content);
        $pdf = (string) base64_decode(is_string($decoded) ? $decoded : $content, true);

        return str_starts_with($pdf, self::PDF_SIGNATURE)
            ? $pdf
            : throw $this->http->invalid('a resposta não é um PDF');
    }

    /**
     * Só pede o cancelamento: o BS2 cancela o boleto depois.
     *
     * @throws ApiException
     */
    public function cancelarBoleto(string $id): void
    {
        $this->request('POST', self::pathOf($id));
    }

    private static function pathOf(string $id): string
    {
        return self::BOLETOS_PATH . '/' . rawurlencode($id);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<mixed>
     */
    private function json(string $method, string $path, array $options = []): array
    {
        return $this->authenticated(
            fn (array $auth): array => $this->http->json($method, $this->ambiente->apiUrl() . $path, $options + $auth),
        );
    }

    /** @param array<string, mixed> $options */
    private function request(string $method, string $path, array $options = []): string
    {
        return $this->authenticated(
            fn (array $auth): string => $this->http->request(
                $method,
                $this->ambiente->apiUrl() . $path,
                $options + $auth,
            ),
        );
    }

    /**
     * @template T
     * @param callable(array<string, mixed>): T $send
     * @return T
     */
    private function authenticated(callable $send): mixed
    {
        $token = $this->token();
        try {
            return $send($this->options() + ['auth_bearer' => $token]);
        } catch (ApiException $e) {
            if (self::HTTP_UNAUTHORIZED !== $e->statusCode) {
                throw $e;
            }
        }
        // outro token foi criado enquanto isso, o que invalidou este
        if ($this->token() === $token) {
            $this->tokens->delete($this->tokenKey);
        }

        return $send($this->options() + ['auth_bearer' => $this->token()]);
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        return null === $this->credenciais->userAgent
            ? []
            : ['headers' => ['User-Agent' => $this->credenciais->userAgent]];
    }

    private function token(): string
    {
        return $this->tokens->get($this->tokenKey, $this->newToken(...))->value;
    }

    private function newToken(): AccessToken
    {
        try {
            $body = $this->http->json('POST', $this->ambiente->apiUrl() . self::TOKEN_PATH, $this->options() + [
                'auth_basic' => [$this->credenciais->clientId, $this->credenciais->clientSecret],
                'body' => ['grant_type' => 'client_credentials', 'scope' => $this->credenciais->scope],
            ]);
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

    /** @param array<mixed> $body uma lista de {descricao, tag} */
    private static function errorOf(array $body): ?string
    {
        $errors = array_filter(array_map(
            static fn (mixed $error): ?string => is_array($error) ? Data::string($error, 'descricao') : null,
            $body,
        ));

        return [] === $errors ? null : implode('; ', $errors);
    }
}
