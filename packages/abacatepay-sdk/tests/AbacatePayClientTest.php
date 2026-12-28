<?php

declare(strict_types=1);

namespace Mangati\AbacatePay\Tests;

use Mangati\AbacatePay\AbacatePayClient;
use Mangati\AbacatePay\AbacatePayWebhook;
use Mangati\AbacatePay\Dto\Customer;
use Mangati\AbacatePay\Dto\PixChargeRequest;
use Mangati\AbacatePay\Types\ChargeStatus;
use Mangati\AbacatePay\Types\WebhookEvent;
use Mangati\Financial\Exception\ApiException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class AbacatePayClientTest extends TestCase
{
    use RecordingHttpClientTrait;

    private const API = 'https://api.abacatepay.com/v2';

    public function testAPixChargeIsCreated(): void
    {
        $charge = $this->client([self::json(['data' => [
            'id' => 'pix_char_1',
            'amount' => 1050,
            'status' => 'PENDING',
            'devMode' => true,
            'brCode' => '000201',
            'expiresAt' => '2026-12-08T10:00:00.000Z',
        ], 'error' => null, 'success' => true])])->createPixCharge(new PixChargeRequest(
            amount: 1050,
            description: 'Serviços',
            expiresIn: 3600,
            externalId: 'ref-1',
            customer: new Customer('Ana', 'ana@example.com', '12345678909', '11999999999'),
        ));

        $this->assertSame(self::API . '/transparents/create', $this->requests[0]['url']);
        $this->assertContains('Authorization: Bearer chave', $this->requests[0]['options']['headers']);
        $this->assertEquals(['method' => 'PIX', 'data' => [
            'amount' => 1050,
            'description' => 'Serviços',
            'expiresIn' => 3600,
            'externalId' => 'ref-1',
            'customer' => [
                'name' => 'Ana',
                'email' => 'ana@example.com',
                'taxId' => '12345678909',
                'cellphone' => '11999999999',
            ],
        ]], $this->sent(0));
        $this->assertSame(['pix_char_1', 1050, '000201'], [$charge->id, $charge->amount, $charge->brCode]);
        $this->assertSame(ChargeStatus::PENDING, $charge->status);
        $this->assertTrue($charge->devMode);
        $this->assertSame('2026-12-08T10:00:00+00:00', $charge->expiresAt?->format(DATE_ATOM));
    }

    public function testOnlyWhatWasGivenIsSent(): void
    {
        $client = $this->client([self::json(['data' => ['id' => 'x', 'brCode' => 'y']])]);
        $client->createPixCharge(new PixChargeRequest(100));

        $this->assertSame(['method' => 'PIX', 'data' => ['amount' => 100]], $this->sent(0));
    }

    public function testAChargeWithoutItsCodeIsUncertain(): void
    {
        try {
            $this->client([self::json(['data' => ['id' => 'x']])])->createPixCharge(new PixChargeRequest(100));
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertTrue($e->isUncertain);
        }
    }

    public function testAChargeIsChecked(): void
    {
        $charge = $this->client([self::json(['data' => ['id' => 'pix_char_1', 'status' => 'PAID']])])
            ->checkPixCharge('pix_char_1');

        $this->assertSame(self::API . '/transparents/check?id=pix_char_1', $this->requests[0]['url']);
        $this->assertSame(ChargeStatus::PAID, $charge->status);
    }

    public function testErrorsInAnyOfTheirForms(): void
    {
        foreach (['Chave inválida', ['message' => 'Chave inválida']] as $error) {
            foreach ([200, 401] as $status) {
                try {
                    $this->client([self::json(['data' => null, 'error' => $error], $status)])->checkPixCharge('x');
                    $this->fail('No exception');
                } catch (ApiException $e) {
                    $this->assertSame('AbacatePay: Chave inválida', $e->getMessage());
                    $this->assertFalse($e->isUncertain);
                }
            }
        }
    }

    public function testWebhooksAreCreatedAndDeleted(): void
    {
        $secret = str_repeat('s', 32);
        $client = $this->client([
            self::json(['data' => ['id' => 'webh_1']]),
            self::json(['error' => null, 'success' => true]),
        ]);

        $this->assertSame('webh_1', $client->createWebhook('App', 'https://app.test/x', $secret));
        $client->deleteWebhook('webh_1');

        $this->assertSame([
            'name' => 'App',
            'endpoint' => 'https://app.test/x',
            'secret' => $secret,
            'events' => ['transparent.completed'],
        ], $this->sent(0));
        $this->assertSame(self::API . '/webhooks/delete?id=webh_1', $this->requests[1]['url']);
        $this->assertSame('POST', $this->requests[1]['method']);
    }

    public function testAReceivedWebhook(): void
    {
        $webhook = AbacatePayWebhook::fromJson((string) json_encode([
            'event' => 'transparent.completed',
            'data' => ['transparent' => ['id' => 'pix_char_1']],
        ]));

        $this->assertSame(WebhookEvent::TRANSPARENT_COMPLETED, $webhook->event);
        $this->assertSame('pix_char_1', $webhook->chargeId);
        $this->assertNull(AbacatePayWebhook::fromJson('nada')->chargeId);

        $this->assertTrue(AbacatePayWebhook::isAuthentic('segredo', 'segredo'));
        $this->assertFalse(AbacatePayWebhook::isAuthentic('segredo', 'outro'));
        $this->assertFalse(AbacatePayWebhook::isAuthentic('segredo', null));
        $this->assertFalse(AbacatePayWebhook::isAuthentic('', ''));
    }

    /** @param list<MockResponse> $responses */
    private function client(array $responses): AbacatePayClient
    {
        return new AbacatePayClient($this->httpClient($responses), 'chave');
    }
}
