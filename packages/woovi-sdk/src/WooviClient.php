<?php

declare(strict_types=1);

namespace Mangati\Woovi;

use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Http\HttpTransport;
use Mangati\Financial\Util\Data;
use Mangati\Woovi\Dto\Charge;
use Mangati\Woovi\Dto\ChargeRequest;
use Mangati\Woovi\Types\Environment;
use Mangati\Woovi\Types\WebhookEvent;
use SensitiveParameter;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * API da Woovi (antiga OpenPix): cobranças Pix e webhooks.
 *
 * @see https://developers.woovi.com/api
 */
final class WooviClient
{
    private const PROVIDER = 'Woovi';
    private const CHARGE_PATH = '/api/v1/charge';
    private const WEBHOOK_PATH = '/api/v1/webhook';

    private readonly HttpTransport $http;

    public function __construct(
        HttpClientInterface $httpClient,
        #[SensitiveParameter]
        private readonly string $appId,
        private readonly Environment $environment = Environment::PRODUCTION,
    ) {
        $this->http = new HttpTransport($httpClient, self::PROVIDER, self::errorOf(...), errorsInSuccess: true);
    }

    /** @throws ApiException */
    public function createCharge(ChargeRequest $request): Charge
    {
        $body = $this->call('POST', self::CHARGE_PATH, ['json' => $request->toArray()]);
        $data = Data::object($body, 'charge') + ['brCode' => Data::string($body, 'brCode')];
        $charge = Charge::fromArray($request->correlationID, $data);

        return null !== $charge->brCode
            ? $charge
            : throw $this->http->invalid('a resposta não tem o código Pix da cobrança');
    }

    /** @throws ApiException */
    public function getCharge(string $correlationID): Charge
    {
        $body = $this->call('GET', self::pathOf(self::CHARGE_PATH, $correlationID));

        return Charge::fromArray($correlationID, Data::object($body, 'charge'));
    }

    /** @throws ApiException */
    public function deleteCharge(string $correlationID): void
    {
        $this->call('DELETE', self::pathOf(self::CHARGE_PATH, $correlationID));
    }

    /**
     * @return string|null o id do webhook, para removê-lo depois
     * @throws ApiException
     */
    public function createWebhook(
        string $name,
        string $url,
        WebhookEvent $event = WebhookEvent::CHARGE_COMPLETED,
    ): ?string {
        $body = $this->call('POST', self::WEBHOOK_PATH, ['json' => ['webhook' => [
            'name' => $name,
            'event' => $event->value,
            'url' => $url,
            'isActive' => true,
        ]]]);

        return Data::string(Data::object($body, 'webhook'), 'id');
    }

    /** @throws ApiException */
    public function deleteWebhook(string $id): void
    {
        $this->call('DELETE', self::pathOf(self::WEBHOOK_PATH, $id));
    }

    private static function pathOf(string $path, string $id): string
    {
        return $path . '/' . rawurlencode($id);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<mixed>
     */
    private function call(string $method, string $path, array $options = []): array
    {
        $options['headers'] = ['Authorization' => $this->appId];

        return $this->http->json($method, $this->environment->apiUrl() . $path, $options);
    }

    /** @param array<mixed> $body */
    private static function errorOf(array $body): ?string
    {
        return Data::string($body, 'error')
            ?? Data::string(Data::object(Data::object($body, 'errors'), '0'), 'message');
    }
}
