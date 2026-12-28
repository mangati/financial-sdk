<?php

declare(strict_types=1);

namespace Mangati\AbacatePay;

use Mangati\AbacatePay\Types\WebhookEvent;
use Mangati\Financial\Util\Data;
use SensitiveParameter;

/**
 * Um webhook recebido. Use-o só como aviso, e confirme o pagamento com
 * AbacatePayClient::checkPixCharge().
 */
final class AbacatePayWebhook
{
    /** O cabeçalho em que a AbacatePay envia o segredo do webhook. */
    public const SECRET_HEADER = 'X-Webhook-Secret';

    /**
     * @param WebhookEvent|null $event null quando não é um dos conhecidos
     * @param array<mixed> $payload
     */
    private function __construct(
        public readonly ?WebhookEvent $event,
        public readonly ?string $chargeId,
        public readonly array $payload,
    ) {
    }

    /**
     * Se o webhook tem o segredo com que foi criado. O X-Webhook-Signature
     * não prova a origem: é feito com uma chave pública.
     *
     * @param string|null $received o valor do cabeçalho SECRET_HEADER
     */
    public static function isAuthentic(
        #[SensitiveParameter] string $secret,
        #[SensitiveParameter] ?string $received,
    ): bool {
        return '' !== $secret && hash_equals($secret, (string) $received);
    }

    public static function fromJson(string $body): self
    {
        $payload = json_decode($body, true);
        $payload = is_array($payload) ? $payload : [];
        $charge = Data::object(Data::object($payload, 'data'), 'transparent');

        return new self(
            WebhookEvent::tryFrom(Data::string($payload, 'event') ?? ''),
            Data::string($charge, 'id'),
            $payload,
        );
    }
}
