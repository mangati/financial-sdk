<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto\Cobranca;

use DateTimeImmutable;
use Mangati\Bs2\Types\Cobranca\StatusBoleto;
use Mangati\Financial\Util\Data;

/** Um boleto simples, emitido ou consultado. */
final class Boleto
{
    /**
     * @param StatusBoleto|null $status null quando não é um dos conhecidos: veja em $dados
     * @param string|null $valorPago o que o pagador pagou, informado pelo banco dele;
     *     só vem em consultarBoleto()
     * @param string|null $valorLiquidado o que entrou na conta, depois da compensação
     * @param array<mixed> $dados a resposta completa da API
     */
    public function __construct(
        public readonly string $id,
        public readonly ?int $nossoNumero,
        public readonly ?string $seuNumero,
        public readonly ?StatusBoleto $status,
        public readonly ?string $valor,
        public readonly ?string $valorPago,
        public readonly ?string $valorLiquidado,
        public readonly ?DateTimeImmutable $vencimento,
        public readonly ?DateTimeImmutable $dataPagamento,
        public readonly ?DateTimeImmutable $dataCancelamento,
        public readonly ?string $codigoBarras,
        public readonly ?string $linhaDigitavel,
        public readonly array $dados,
    ) {
    }

    /** @param array<mixed> $dados */
    public static function fromArray(string $id, array $dados): self
    {
        return new self(
            $id,
            Data::int($dados, 'nossoNumero'),
            Data::string($dados, 'seuNumero'),
            StatusBoleto::tryFrom(Data::int($dados, 'status') ?? 0),
            Data::decimal($dados, 'valor'),
            Data::decimal($dados, 'valorPago'),
            Data::decimal($dados, 'valorLiquidado'),
            Data::date($dados, 'vencimento'),
            Data::date($dados, 'pagamento'),
            Data::date($dados, 'cancelamento'),
            // a emissão e as consultas dão nomes diferentes ao mesmo campo
            Data::string($dados, 'codigoBarras') ?? Data::string($dados, 'codigoDeBarra'),
            Data::string($dados, 'linhaDigitavel'),
            $dados,
        );
    }
}
