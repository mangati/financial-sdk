<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto;

use DateTimeImmutable;
use Mangati\Bs2\Types\Situacao;
use Mangati\Financial\Util\Data;

/** Um boleto consultado. */
final class Boleto
{
    /**
     * @param Situacao|null $situacao null quando não é uma das conhecidas: veja em $dados
     * @param string|null $valor o emitido, em reais: a API não informa quanto foi pago
     * @param array<mixed> $dados a resposta completa da API
     */
    public function __construct(
        public readonly string $id,
        public readonly ?Situacao $situacao,
        public readonly ?string $valor,
        public readonly ?DateTimeImmutable $dataPagamento,
        public readonly array $dados,
    ) {
    }

    /** @param array<mixed> $dados */
    public static function fromArray(string $id, array $dados): self
    {
        $cobranca = Data::object($dados, 'dadosCobranca');

        return new self(
            $id,
            Situacao::tryFrom(Data::string($dados, 'situacao') ?? ''),
            Data::decimal($cobranca, 'valor'),
            Data::date($cobranca, 'dataPagamento'),
            $dados,
        );
    }
}
