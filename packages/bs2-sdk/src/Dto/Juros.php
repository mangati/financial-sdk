<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto;

use Mangati\Bs2\Types\TipoJuros;

final class Juros
{
    /** @param string $valor em reais ou em porcentagem, conforme o tipo: "1.00" */
    public function __construct(
        public readonly TipoJuros $tipo,
        public readonly string $valor,
    ) {
    }
}
