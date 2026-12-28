<?php

declare(strict_types=1);

namespace Mangati\Woovi\Dto;

use DateTimeImmutable;
use Mangati\Financial\Util\Data;
use Mangati\Woovi\Types\ChargeStatus;

final class Charge
{
    /**
     * @param ChargeStatus|null $status null quando não é um dos conhecidos: veja em $data
     * @param int|null $value em centavos
     * @param string|null $brCode o Pix copia e cola
     * @param array<mixed> $data a cobrança completa, como a API devolveu
     */
    public function __construct(
        public readonly string $correlationID,
        public readonly ?ChargeStatus $status,
        public readonly ?int $value,
        public readonly ?string $brCode,
        public readonly ?string $transactionID,
        public readonly ?DateTimeImmutable $paidAt,
        public readonly ?DateTimeImmutable $expiresDate,
        public readonly ?string $paymentLinkUrl,
        public readonly ?string $qrCodeImage,
        public readonly array $data,
    ) {
    }

    /** @param array<mixed> $data */
    public static function fromArray(string $correlationID, array $data): self
    {
        return new self(
            $correlationID,
            ChargeStatus::tryFrom(Data::string($data, 'status') ?? ''),
            Data::int($data, 'value'),
            Data::string($data, 'brCode'),
            Data::string($data, 'transactionID'),
            Data::date($data, 'paidAt'),
            Data::date($data, 'expiresDate'),
            Data::string($data, 'paymentLinkUrl'),
            Data::string($data, 'qrCodeImage'),
            $data,
        );
    }
}
