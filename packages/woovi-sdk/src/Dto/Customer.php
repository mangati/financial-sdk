<?php

declare(strict_types=1);

namespace Mangati\Woovi\Dto;

final class Customer
{
    /** @param string|null $taxID CPF ou CNPJ */
    public function __construct(
        public readonly string $name,
        public readonly ?string $taxID = null,
        public readonly ?string $email = null,
    ) {
    }
}
