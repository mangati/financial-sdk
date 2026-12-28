<?php

declare(strict_types=1);

namespace Mangati\AbacatePay;

use Mangati\AbacatePay\Dto\PixCharge;
use Mangati\AbacatePay\Dto\PixChargeRequest;
use Mangati\AbacatePay\Types\WebhookEvent;
use Mangati\Financial\Exception\ApiException;
use Mangati\Financial\Http\HttpTransport;
use Mangati\Financial\Util\Data;
use SensitiveParameter;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * API v2 da AbacatePay: cobranças Pix transparentes e webhooks. O ambiente
 * é o da chave: as de testes começam com abc_dev_.
 *
 * @see https://docs.abacatepay.com
 */
final class AbacatePayClient
{
    private const PROVIDER = 'AbacatePay';
    private const API_URL = 'https://api.abacatepay.com/v2';

    private readonly HttpTransport $http;

    public function __construct(
        HttpClientInterface $httpClient,
        #[SensitiveParameter]
        private readonly string $apiKey,
    ) {
        $this->http = new HttpTransport($httpClient, self::PROVIDER, self::errorOf(...), errorsInSuccess: true);
    }

    /** @throws ApiException */
    public function createPixCharge(PixChargeRequest $request): PixCharge
    {
        $data = $this->call('POST', '/transparents/create', ['json' => $request->toArray()]);
        $charge = PixCharge::fromArray(Data::string($data, 'id') ?? '', $data);

        return '' !== $charge->id && null !== $charge->brCode
            ? $charge
            : throw $this->http->invalid('a resposta não tem a cobrança Pix');
    }

    /**
     * A situação da cobrança. A API não informa quando nem quanto foi pago.
     *
     * @throws ApiException
     */
    public function checkPixCharge(string $id): PixCharge
    {
        return PixCharge::fromArray($id, $this->call('GET', '/transparents/check', ['query' => ['id' => $id]]));
    }

    /**
     * A chave precisa da permissão WEBHOOK:CREATE.
     *
     * @param string $endpoint https
     * @param string $secret a partir de 32 caracteres; vem em cada webhook, para conferir a origem
     * @param non-empty-list<WebhookEvent> $events
     * @return string o id do webhook
     * @throws ApiException
     */
    public function createWebhook(
        string $name,
        string $endpoint,
        #[SensitiveParameter] string $secret,
        array $events = [WebhookEvent::TRANSPARENT_COMPLETED],
    ): string {
        $data = $this->call('POST', '/webhooks/create', ['json' => [
            'name' => $name,
            'endpoint' => $endpoint,
            'secret' => $secret,
            'events' => array_map(static fn (WebhookEvent $event): string => $event->value, $events),
        ]]);

        return Data::string($data, 'id') ?? throw $this->http->invalid('a resposta não tem o id do webhook');
    }

    /**
     * A chave precisa da permissão WEBHOOK:DELETE.
     *
     * @throws ApiException
     */
    public function deleteWebhook(string $id): void
    {
        $this->call('POST', '/webhooks/delete', ['query' => ['id' => $id]]);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<mixed>
     */
    private function call(string $method, string $path, array $options): array
    {
        $options['auth_bearer'] = $this->apiKey;

        return Data::object($this->http->json($method, self::API_URL . $path, $options), 'data');
    }

    /** @param array<mixed> $body */
    private static function errorOf(array $body): ?string
    {
        return Data::string($body, 'error') ?? Data::string(Data::object($body, 'error'), 'message');
    }
}
