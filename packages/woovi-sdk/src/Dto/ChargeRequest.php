<?php

declare(strict_types=1);

namespace Mangati\Woovi\Dto;

use Mangati\Financial\Util\Data;

final class ChargeRequest
{
    /**
     * @param string $correlationID a referência única da cobrança no seu sistema, pela qual ela é consultada
     * @param int $value em centavos
     * @param int|null $expiresIn em segundos
     */
    public function __construct(
        public readonly string $correlationID,
        public readonly int $value,
        public readonly ?string $comment = null,
        public readonly ?int $expiresIn = null,
        public readonly ?Customer $customer = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $customer = null === $this->customer ? null : Data::filled(get_object_vars($this->customer));

        return Data::filled(['customer' => $customer] + get_object_vars($this));
    }
}
