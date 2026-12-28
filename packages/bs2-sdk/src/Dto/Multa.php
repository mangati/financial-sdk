<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto;

use Mangati\Bs2\Types\TipoMulta;

final class Multa
{
    /** @param string $valor em reais ou em porcentagem, conforme o tipo: "2.00" */
    public function __construct(
        public readonly TipoMulta $tipo,
        public readonly string $valor,
    ) {
    }
}
