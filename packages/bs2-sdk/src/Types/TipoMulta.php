<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types;

enum TipoMulta: string
{
    case VALOR_FIXO = 'ValorFixo';
    case VALOR_PERCENTUAL = 'ValorPercentual';
}
