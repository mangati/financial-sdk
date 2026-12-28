<?php

declare(strict_types=1);

namespace Mangati\Inter\Dto;

use Mangati\Financial\Util\Data;

/** Os juros por atraso. */
final class Mora
{
    /** @param array<string, mixed> $dados */
    private function __construct(private readonly array $dados)
    {
    }

    /** @param string $taxa em porcentagem ao mês: "1.00" */
    public static function taxaMensal(string $taxa): self
    {
        return new self(['codigo' => 'TAXAMENSAL', 'taxa' => Data::number($taxa)]);
    }

    /** @param string $valor em reais por dia: "0.50" */
    public static function valorDia(string $valor): self
    {
        return new self(['codigo' => 'VALORDIA', 'valor' => Data::number($valor)]);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->dados;
    }
}
