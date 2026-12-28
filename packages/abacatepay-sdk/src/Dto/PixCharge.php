<?php

declare(strict_types=1);

namespace Mangati\AbacatePay\Dto;

use DateTimeImmutable;
use Mangati\AbacatePay\Types\ChargeStatus;
use Mangati\Financial\Util\Data;

final class PixCharge
{
    /**
     * @param ChargeStatus|null $status null quando não é um dos conhecidos: veja em $data
     * @param int|null $amount em centavos; a consulta não informa
     * @param string|null $brCode o Pix copia e cola; a consulta não informa
     * @param bool $devMode criada com uma chave de testes; a consulta não informa
     * @param array<mixed> $data a resposta completa da API
     */
    public function __construct(
        public readonly string $id,
        public readonly ?ChargeStatus $status,
        public readonly ?int $amount,
        public readonly ?string $brCode,
        public readonly ?string $brCodeBase64,
        public readonly bool $devMode,
        public readonly ?DateTimeImmutable $expiresAt,
        public readonly array $data,
    ) {
    }

    /** @param array<mixed> $data */
    public static function fromArray(string $id, array $data): self
    {
        return new self(
            $id,
            ChargeStatus::tryFrom(Data::string($data, 'status') ?? ''),
            Data::int($data, 'amount'),
            Data::string($data, 'brCode'),
            Data::string($data, 'brCodeBase64'),
            true === ($data['devMode'] ?? false),
            Data::date($data, 'expiresAt'),
            $data,
        );
    }
}
