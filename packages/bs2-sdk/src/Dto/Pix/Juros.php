<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto\Pix;

use Mangati\Bs2\Types\Pix\ModalidadeJuros;
use Mangati\Financial\Util\Data;

final class Juros
{
    /** @param string $valor em reais ou em porcentagem, conforme a modalidade: "1.00" */
    public function __construct(
        public readonly ModalidadeJuros $modalidade,
        public readonly string $valor,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['modalidade' => $this->modalidade->value, 'valorPerc' => Data::number($this->valor)];
    }
}
