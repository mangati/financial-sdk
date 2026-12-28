<?php

declare(strict_types=1);

namespace Mangati\AbacatePay\Dto;

use Mangati\Financial\Util\Data;

final class PixChargeRequest
{
    /**
     * @param int $amount em centavos, a partir de 100
     * @param int|null $expiresIn em segundos, a partir de 300
     * @param string|null $externalId a referência da cobrança no seu sistema
     */
    public function __construct(
        public readonly int $amount,
        public readonly ?string $description = null,
        public readonly ?int $expiresIn = null,
        public readonly ?string $externalId = null,
        public readonly ?Customer $customer = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $customer = null === $this->customer ? null : get_object_vars($this->customer);

        return ['method' => 'PIX', 'data' => Data::filled(['customer' => $customer] + get_object_vars($this))];
    }
}
