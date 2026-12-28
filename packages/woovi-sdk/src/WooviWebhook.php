<?php

declare(strict_types=1);

namespace Mangati\Woovi;

use Mangati\Financial\Util\Data;
use Mangati\Woovi\Types\WebhookEvent;

/** Um webhook recebido, depois de conferido com o WooviWebhookVerifier. */
final class WooviWebhook
{
    /**
     * @param WebhookEvent|null $event null quando não é um dos conhecidos
     * @param array<mixed> $payload
     */
    private function __construct(
        public readonly ?WebhookEvent $event,
        public readonly ?string $correlationID,
        public readonly array $payload,
    ) {
    }

    public static function fromJson(string $body): self
    {
        $payload = json_decode($body, true);
        $payload = is_array($payload) ? $payload : [];

        return new self(
            WebhookEvent::tryFrom(Data::string($payload, 'event') ?? ''),
            Data::string(Data::object($payload, 'charge'), 'correlationID')
                ?? Data::string(Data::object(Data::object($payload, 'pix'), 'charge'), 'correlationID'),
            $payload,
        );
    }
}
