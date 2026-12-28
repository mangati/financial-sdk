<?php

declare(strict_types=1);

namespace Mangati\Financial\Http;

use Closure;
use Mangati\Financial\Exception\ApiException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Faz as requisições de um provedor: tudo que não é uma resposta de sucesso
 * vira ApiException.
 */
final class HttpTransport
{
    private const HTTP_REDIRECTION = 300;
    private const HTTP_SERVER_ERROR = 500;

    /**
     * @param Closure(array<mixed>): ?string $errorOf a mensagem de erro em um corpo, se houver
     * @param bool $errorsInSuccess se o provedor também informa erros em respostas 2xx
     */
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $provider,
        private readonly Closure $errorOf,
        private readonly bool $errorsInSuccess = false,
    ) {
    }

    /**
     * @param array<string, mixed> $options as opções do HttpClient do Symfony
     * @return string o corpo da resposta
     */
    public function request(string $method, string $url, array $options = []): string
    {
        try {
            $response = $this->httpClient->request($method, $url, $options);
            $status = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (HttpClientExceptionInterface $e) {
            throw new ApiException(
                $this->provider,
                'sem resposta: ' . $e->getMessage(),
                isUncertain: true,
                previous: $e,
            );
        }
        if ($status < self::HTTP_REDIRECTION) {
            return $content;
        }

        $body = json_decode($content, true);

        throw new ApiException(
            $this->provider,
            (is_array($body) ? ($this->errorOf)($body) : null) ?? 'HTTP ' . $status,
            $status,
            $content,
            isUncertain: $status >= self::HTTP_SERVER_ERROR,
        );
    }

    /**
     * @param array<string, mixed> $options as opções do HttpClient do Symfony
     * @return array<mixed> o JSON da resposta; vazio quando ela não tem corpo
     */
    public function json(string $method, string $url, array $options = []): array
    {
        $content = $this->request($method, $url, $options);
        if ('' === trim($content)) {
            return [];
        }
        $body = json_decode($content, true);
        if (!is_array($body)) {
            throw $this->invalid('a resposta não é um JSON válido', $content);
        }
        $error = $this->errorsInSuccess ? ($this->errorOf)($body) : null;
        if (null !== $error) {
            throw new ApiException($this->provider, $error, body: $content);
        }

        return $body;
    }

    /** Uma resposta de sucesso sem o que deveria ter: o pedido pode ter sido atendido. */
    public function invalid(string $message, ?string $body = null): ApiException
    {
        return new ApiException($this->provider, $message, body: $body, isUncertain: true);
    }
}
