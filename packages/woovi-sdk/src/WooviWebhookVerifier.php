<?php

declare(strict_types=1);

namespace Mangati\Woovi;

use Mangati\Financial\Clock\SystemClock;
use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Http\HttpTransport;
use Mangati\Financial\Util\Data;
use Mangati\Woovi\Types\Environment;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Confere se um webhook foi enviado pela Woovi, pela assinatura do corpo.
 *
 * As chaves públicas são lidas de novo a cada hora, e as anteriores
 * continuam em uso enquanto não for possível lê-las.
 *
 * @see https://developers.woovi.com/docs/webhook/seguranca/webhook-public-keys
 */
final class WooviWebhookVerifier
{
    public const SIGNATURE_HEADER = 'x-webhook-signature';

    private const PROVIDER = 'Woovi';
    private const PATH = '/api/v1/webhook/public-keys';
    private const CACHE_KEY = 'mangati_woovi_webhook_keys_';
    private const FRESH_SECONDS = 3600;
    private const KEPT_SECONDS = 30 * 86400;
    private const TIMEOUT_SECONDS = 5;

    private readonly HttpTransport $http;

    public function __construct(
        HttpClientInterface $httpClient,
        private readonly CacheItemPoolInterface $cache,
        private readonly Environment $environment = Environment::PRODUCTION,
        private readonly ClockInterface $clock = new SystemClock(),
    ) {
        $this->http = new HttpTransport($httpClient, self::PROVIDER, static fn (array $body): ?string => null);
    }

    /**
     * @param string $body o corpo recebido, sem nenhuma alteração
     * @param string|null $signature o valor do cabeçalho SIGNATURE_HEADER
     * @throws ApiException quando não há como ler as chaves públicas
     */
    public function isAuthentic(string $body, ?string $signature): bool
    {
        $decoded = base64_decode((string) $signature, true);
        if (false === $decoded || '' === $decoded) {
            return false;
        }
        foreach ($this->keys() as $key) {
            if (1 === openssl_verify($body, $decoded, $key, OPENSSL_ALGO_SHA256)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function keys(): array
    {
        $item = $this->cache->getItem(self::CACHE_KEY . $this->environment->value);
        $kept = $item->isHit() ? $item->get() : null;
        $now = $this->clock->now()->getTimestamp();
        if (null !== $kept && $now - $kept['at'] < self::FRESH_SECONDS) {
            return $kept['keys'];
        }
        try {
            $keys = $this->read();
        } catch (ApiException $e) {
            return $kept['keys'] ?? throw $e;
        }
        $this->cache->save($item->set(['at' => $now, 'keys' => $keys])->expiresAfter(self::KEPT_SECONDS));

        return $keys;
    }

    /** @return non-empty-list<string> em PEM */
    private function read(): array
    {
        $body = $this->http->json('GET', $this->environment->apiUrl() . self::PATH, [
            'timeout' => self::TIMEOUT_SECONDS,
            'max_duration' => self::TIMEOUT_SECONDS,
        ]);
        $keys = [];
        foreach (Data::object($body, 'public_keys') as $listed) {
            $key = is_array($listed) ? Data::string($listed, 'key') : null;
            if (null !== $key && false !== openssl_pkey_get_public($key)) {
                $keys[] = $key;
            }
        }

        return [] !== $keys ? $keys : throw $this->http->invalid('a resposta não tem as chaves públicas');
    }
}
