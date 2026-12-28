<?php

declare(strict_types=1);

namespace Mangati\Woovi\Tests;

use Mangati\Financial\Exception\ApiException;
use Mangati\Woovi\WooviWebhookVerifier;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WooviWebhookVerifierTest extends TestCase
{
    use RecordingHttpClientTrait;

    private const BODY = '{"event":"OPENPIX:CHARGE_COMPLETED"}';

    private MockClock $clock;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-01 10:00:00');
    }

    public function testOnlyWhatWooviSignedIsAuthentic(): void
    {
        [$old, $current, $other] = [self::key(), self::key(), self::key()];
        $verifier = $this->verifier([self::keys($old, $current)]);

        $this->assertTrue($verifier->isAuthentic(self::BODY, self::sign($current)));
        $this->assertTrue($verifier->isAuthentic(self::BODY, self::sign($old)), 'a rotation publishes both');
        $this->assertFalse($verifier->isAuthentic(self::BODY, self::sign($other)));
        $this->assertFalse($verifier->isAuthentic(self::BODY . ' ', self::sign($current)));
        $this->assertSame('https://api.woovi.com/api/v1/webhook/public-keys', $this->requests[0]['url']);
        $this->assertCount(1, $this->requests);
    }

    public function testWithoutASignatureTheKeysArentEvenRead(): void
    {
        $verifier = $this->verifier([]);

        $this->assertFalse($verifier->isAuthentic(self::BODY, null));
        $this->assertFalse($verifier->isAuthentic(self::BODY, '***'));
    }

    public function testTheKeysAreReadEveryHourAndKeptWhileTheyCantBe(): void
    {
        [$first, $second] = [self::key(), self::key()];
        $down = new MockResponse('', ['http_code' => 503]);
        $verifier = $this->verifier([self::keys($first), $down, self::keys($second)]);

        $this->assertTrue($verifier->isAuthentic(self::BODY, self::sign($first)));
        $this->clock->sleep(3600);
        $this->assertTrue($verifier->isAuthentic(self::BODY, self::sign($first)), 'unavailable: the ones of before');
        $this->assertTrue($verifier->isAuthentic(self::BODY, self::sign($second)));
        $this->assertCount(3, $this->requests);
    }

    public function testWithoutAnyKeyItCantBeTold(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Woovi: a resposta não tem as chaves públicas');
        $this->verifier([self::json(['public_keys' => [['key' => 'x']]])])->isAuthentic(self::BODY, 'YQ==');
    }

    /** @param list<MockResponse> $responses */
    private function verifier(array $responses): WooviWebhookVerifier
    {
        $cache = new ArrayAdapter();

        return new WooviWebhookVerifier($this->httpClient($responses), $cache, clock: $this->clock);
    }

    private static function key(): OpenSSLAsymmetricKey
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        self::assertNotFalse($key);

        return $key;
    }

    private static function keys(OpenSSLAsymmetricKey ...$keys): MockResponse
    {
        return self::json(['public_keys' => array_map(
            static fn (OpenSSLAsymmetricKey $key): array => ['key' => openssl_pkey_get_details($key)['key'] ?? ''],
            $keys,
        )]);
    }

    private static function sign(OpenSSLAsymmetricKey $key): string
    {
        openssl_sign(self::BODY, $signature, $key, OPENSSL_ALGO_SHA256);

        return base64_encode($signature);
    }
}
