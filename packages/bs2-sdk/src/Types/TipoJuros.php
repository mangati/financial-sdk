<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types;

enum TipoJuros: string
{
    case FIXO_POR_DIA_CORRIDO = 'FixoPorDiaCorrido';
    case PERCENTUAL_AO_DIA_CORRIDO = 'PercentualAoDiaCorrido';
    case PERCENTUAL_AO_MES_CORRIDO = 'PercentualAoMesCorrido';
}
