<?php

declare(strict_types=1);

namespace Mangati\Inter\Dto;

use DateTimeInterface;
use InvalidArgumentException;
use Mangati\Financial\Util\Data;
use Mangati\Inter\Types\FormaRecebimento;

/** Uma cobrança a emitir: boleto, com ou sem Pix. */
final class NovaCobranca
{
    private const MAX_LINHAS = 5;

    /**
     * @param string $seuNumero até 15 caracteres
     * @param string $valorNominal em reais, a partir de "2.50"
     * @param int $numDiasAgenda dias após o vencimento até o Inter cancelar a cobrança não paga
     * @param list<string> $mensagem até 5 linhas de 78 caracteres, impressas no boleto
     * @param list<FormaRecebimento> $formasRecebimento
     */
    public function __construct(
        public readonly string $seuNumero,
        public readonly string $valorNominal,
        public readonly DateTimeInterface $dataVencimento,
        public readonly int $numDiasAgenda,
        public readonly Pagador $pagador,
        public readonly ?Multa $multa = null,
        public readonly ?Mora $mora = null,
        public readonly array $mensagem = [],
        public readonly array $formasRecebimento = [FormaRecebimento::BOLETO, FormaRecebimento::PIX],
    ) {
        if (count($mensagem) > self::MAX_LINHAS) {
            throw new InvalidArgumentException(sprintf('A mensagem tem no máximo %d linhas.', self::MAX_LINHAS));
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $mensagem = [];
        foreach ($this->mensagem as $index => $linha) {
            $mensagem['linha' . ($index + 1)] = $linha;
        }

        return [
            'seuNumero' => $this->seuNumero,
            'valorNominal' => Data::number($this->valorNominal),
            'dataVencimento' => $this->dataVencimento->format('Y-m-d'),
            'numDiasAgenda' => $this->numDiasAgenda,
            'pagador' => $this->pagador->toArray(),
        ] + Data::filled([
            'multa' => $this->multa?->toArray(),
            'mora' => $this->mora?->toArray(),
            'mensagem' => $mensagem,
            'formasRecebimento' => array_map(
                static fn (FormaRecebimento $forma): string => $forma->value,
                $this->formasRecebimento,
            ),
        ]);
    }
}
