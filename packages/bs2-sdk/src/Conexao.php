<?php

declare(strict_types=1);

namespace Mangati\Bs2;

use Mangati\Bs2\Dto\Credenciais;
use Mangati\Bs2\Types\Ambiente;
use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Http\HttpTransport;
use Mangati\Financial\Token\AccessToken;
use Mangati\Financial\Token\InMemoryTokenStore;
use Mangati\Financial\Token\TokenStoreInterface;
use Mangati\Financial\Util\Data;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * As requisições ao BS2, com o token da aplicação.
 *
 * @internal
 */
final class Conexao
{
    private const PROVIDER = 'BS2';
    private const TOKEN_PATH = '/auth/oauth/v2/token';
    private const TOKEN_MARGIN_SECONDS = 30;
    private const PDF_SIGNATURE = '%PDF';
    private const HTTP_UNAUTHORIZED = 401;

    private readonly HttpTransport $http;
    private readonly TokenStoreInterface $tokens;
    private readonly string $tokenKey;

    public function __construct(
        HttpClientInterface $httpClient,
        private readonly Credenciais $credenciais,
        private readonly Ambiente $ambiente,
        ?TokenStoreInterface $tokens,
        private readonly ClockInterface $clock,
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
     * @param array<string, mixed> $options
     * @return array<mixed>
     */
    public function json(string $method, string $path, array $options = []): array
    {
        return $this->authenticated(
            fn (array $auth): array => $this->http->json($method, $this->ambiente->apiUrl() . $path, $options + $auth),
        );
    }

    /** @param array<string, mixed> $options */
    public function request(string $method, string $path, array $options = []): string
    {
        return $this->authenticated(
            fn (array $auth): string => $this->http->request(
                $method,
                $this->ambiente->apiUrl() . $path,
                $options + $auth,
            ),
        );
    }

    /** O PDF que está em $path, binário ou em base64. */
    public function pdf(string $path): string
    {
        $content = trim($this->request('GET', $path));
        if (str_starts_with($content, self::PDF_SIGNATURE)) {
            return $content;
        }
        // em base64, puro ou como uma string JSON
        $decoded = json_decode($content);
        $pdf = (string) base64_decode(is_string($decoded) ? $decoded : $content, true);

        return str_starts_with($pdf, self::PDF_SIGNATURE)
            ? $pdf
            : throw $this->invalid('a resposta não é um PDF');
    }

    /** Uma resposta de sucesso sem o que deveria ter: o pedido pode ter sido atendido. */
    public function invalid(string $message): ApiException
    {
        return $this->http->invalid($message);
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
        $grant = $this->grant();
        try {
            $body = $this->http->json('POST', $this->ambiente->apiUrl() . self::TOKEN_PATH, $this->options() + [
                'auth_basic' => [$this->credenciais->clientId, $this->credenciais->clientSecret],
                'body' => $grant + ['scope' => $this->credenciais->scope],
            ]);
        } catch (ApiException $e) {
            throw $e->asCertain(); // nada foi pedido ainda além do token
        }
        $refreshToken = Data::string($body, 'refresh_token');
        if (null !== $refreshToken) {
            // o anterior já não vale
            $this->credenciais->refreshTokens?->save($refreshToken);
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

    /** @return array<string, string> */
    private function grant(): array
    {
        $usuario = $this->credenciais->usuario;

        return match (true) {
            null !== $this->credenciais->refreshTokens => [
                'grant_type' => 'refresh_token',
                'refresh_token' => $this->credenciais->refreshTokens->get(),
            ],
            null !== $usuario => [
                'grant_type' => 'password',
                'username' => $usuario->login,
                'password' => $usuario->senha,
            ],
            default => ['grant_type' => 'client_credentials'],
        };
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
