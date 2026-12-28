<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto;

use DateTimeInterface;
use Mangati\Financial\Util\Data;

/** Um boleto híbrido (boleto com Pix) a emitir. */
final class NovoBoleto
{
    private const DATE_FORMAT = 'Y-m-d';

    /**
     * @param string $seuNumero único: é por ele que o boleto é encontrado se a resposta não vier
     * @param string $valor em reais: "10.50"
     */
    public function __construct(
        public readonly string $seuNumero,
        public readonly string $valor,
        public readonly DateTimeInterface $dataVencimento,
        public readonly DateTimeInterface $dataLimitePosVencimento,
        public readonly Pagador $pagador,
        public readonly ?Multa $multa = null,
        public readonly ?Juros $juros = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $cobranca = [
            'seuNumero' => $this->seuNumero,
            'dataVencimento' => $this->dataVencimento->format(self::DATE_FORMAT),
            'dataLimitePosVencimento' => $this->dataLimitePosVencimento->format(self::DATE_FORMAT),
            'valor' => Data::number($this->valor),
        ];
        if (null !== $this->multa) {
            $cobranca['multa'] = [
                'tipo' => $this->multa->tipo->value,
                'valor' => Data::number($this->multa->valor),
            ];
        }
        if (null !== $this->juros) {
            $cobranca['juros'] = [
                'tipo' => $this->juros->tipo->value,
                'valor' => Data::number($this->juros->valor),
            ];
        }

        return ['dadosCobranca' => $cobranca, 'dadosPagador' => $this->pagador->toArray()];
    }
}
