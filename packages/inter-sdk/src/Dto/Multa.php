<?php

declare(strict_types=1);

namespace Mangati\Inter\Dto;

use Mangati\Financial\Util\Data;

/** A multa por atraso, cobrada uma vez. */
final class Multa
{
    /** @param array<string, mixed> $dados */
    private function __construct(private readonly array $dados)
    {
    }

    /** @param string $taxa em porcentagem: "2.00" */
    public static function percentual(string $taxa): self
    {
        return new self(['codigo' => 'PERCENTUAL', 'taxa' => Data::number($taxa)]);
    }

    /** @param string $valor em reais: "5.00" */
    public static function valorFixo(string $valor): self
    {
        return new self(['codigo' => 'VALORFIXO', 'valor' => Data::number($valor)]);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->dados;
    }
}
