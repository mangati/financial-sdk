<?php

declare(strict_types=1);

namespace Mangati\Woovi\Tests;

use Mangati\Financial\Exception\ApiException;
use Mangati\Woovi\Dto\ChargeRequest;
use Mangati\Woovi\Dto\Customer;
use Mangati\Woovi\Types\ChargeStatus;
use Mangati\Woovi\Types\Environment;
use Mangati\Woovi\Types\WebhookEvent;
use Mangati\Woovi\WooviClient;
use Mangati\Woovi\WooviWebhook;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class WooviClientTest extends TestCase
{
    use RecordingHttpClientTrait;

    private const API = 'https://api.woovi-sandbox.com/api/v1';

    public function testAChargeIsCreated(): void
    {
        $charge = $this->client([self::json([
            'charge' => ['status' => 'ACTIVE', 'value' => 1050, 'expiresDate' => '2026-12-08T10:00:00.000Z'],
            'correlationID' => 'ref-1',
            'brCode' => '000201',
        ])])->createCharge(new ChargeRequest('ref-1', 1050, 'Serviços', 3600, new Customer('Ana', '12345678909')));

        $this->assertSame(['POST', self::API . '/charge'], [$this->requests[0]['method'], $this->requests[0]['url']]);
        $this->assertContains('Authorization: app-id', $this->requests[0]['options']['headers']);
        $this->assertEquals([
            'correlationID' => 'ref-1',
            'value' => 1050,
            'comment' => 'Serviços',
            'expiresIn' => 3600,
            'customer' => ['name' => 'Ana', 'taxID' => '12345678909'],
        ], $this->sent(0));
        $this->assertSame(['ref-1', 1050, '000201'], [$charge->correlationID, $charge->value, $charge->brCode]);
        $this->assertSame(ChargeStatus::ACTIVE, $charge->status);
    }

    public function testAChargeWithoutItsCodeIsUncertain(): void
    {
        try {
            $this->client([self::json(['charge' => []])])->createCharge(new ChargeRequest('ref-1', 100));
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertTrue($e->isUncertain);
        }
    }

    public function testAPaidChargeIsRead(): void
    {
        $charge = $this->client([self::json(['charge' => [
            'status' => 'COMPLETED',
            'value' => 1050,
            'paidAt' => '2026-12-03T13:00:00.000Z',
            'transactionID' => 'tx-1',
        ]])])->getCharge('ref/1');

        $this->assertSame(self::API . '/charge/ref%2F1', $this->requests[0]['url']);
        $this->assertSame(ChargeStatus::COMPLETED, $charge->status);
        $this->assertSame('tx-1', $charge->transactionID);
        $this->assertSame('2026-12-03T13:00:00+00:00', $charge->paidAt?->format(DATE_ATOM));
    }

    public function testAChargeAndAWebhookAreDeleted(): void
    {
        $client = $this->client([self::json(['status' => 'OK']), self::json(['status' => 'OK'])]);
        $client->deleteCharge('ref-1');
        $client->deleteWebhook('wh-1');

        $this->assertSame(['DELETE', 'DELETE'], array_column($this->requests, 'method'));
        $this->assertSame(
            [self::API . '/charge/ref-1', self::API . '/webhook/wh-1'],
            array_column($this->requests, 'url'),
        );
    }

    public function testErrorsInAnyOfTheirForms(): void
    {
        foreach ([['error' => 'appID inválido'], ['errors' => [['message' => 'appID inválido']]]] as $body) {
            foreach ([200, 401] as $status) {
                try {
                    $this->client([self::json($body, $status)])->getCharge('x');
                    $this->fail('No exception');
                } catch (ApiException $e) {
                    $this->assertSame('Woovi: appID inválido', $e->getMessage());
                }
            }
        }
    }

    public function testAWebhookIsCreated(): void
    {
        $id = $this->client([self::json(['webhook' => ['id' => 'wh-1']])])->createWebhook('App', 'https://app.test/x');

        $this->assertSame('wh-1', $id);
        $this->assertSame(['webhook' => [
            'name' => 'App',
            'event' => 'OPENPIX:CHARGE_COMPLETED',
            'url' => 'https://app.test/x',
            'isActive' => true,
        ]], $this->sent(0));
    }

    public function testAReceivedWebhook(): void
    {
        $charge = ['correlationID' => 'ref-1'];
        foreach ([['charge' => $charge], ['pix' => ['charge' => $charge]]] as $payload) {
            $webhook = WooviWebhook::fromJson((string) json_encode(['event' => 'OPENPIX:CHARGE_COMPLETED'] + $payload));

            $this->assertSame(WebhookEvent::CHARGE_COMPLETED, $webhook->event);
            $this->assertSame('ref-1', $webhook->correlationID);
        }
        $this->assertNull(WooviWebhook::fromJson('nada')->correlationID);
    }

    /** @param list<MockResponse> $responses */
    private function client(array $responses): WooviClient
    {
        return new WooviClient($this->httpClient($responses), 'app-id', Environment::SANDBOX);
    }
}
