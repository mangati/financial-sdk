<?php

declare(strict_types=1);

namespace Mangati\AbacatePay\Dto;

/** Quem paga: opcional no Pix, mas só com todos os campos. */
final class Customer
{
    /** @param string $taxId CPF ou CNPJ */
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $taxId,
        public readonly string $cellphone,
    ) {
    }
}
