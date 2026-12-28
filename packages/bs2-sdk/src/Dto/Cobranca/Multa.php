<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto\Cobranca;

use DateTimeInterface;
use Mangati\Financial\Util\Data;

/** A multa e os juros de um boleto pago depois do vencimento. */
final class Multa
{
    /**
     * @param string $valor a multa em porcentagem, cobrada uma vez: "2.00"
     * @param string $juros em porcentagem ao dia: "0.03"
     * @param DateTimeInterface|null $data a partir de quando, sempre depois do vencimento
     */
    public function __construct(
        public readonly string $valor = '0.00',
        public readonly string $juros = '0.00',
        public readonly ?DateTimeInterface $data = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return Data::filled([
            'valor' => Data::number($this->valor),
            'juros' => Data::number($this->juros),
            'data' => $this->data?->format('Y-m-d\T00:00:00'),
        ]);
    }
}
