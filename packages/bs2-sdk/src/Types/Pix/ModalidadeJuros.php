<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types\Pix;

enum ModalidadeJuros: string
{
    case VALOR_DIAS_CORRIDOS = 'ValorDiasCorridos';
    case PERCENTUAL_AO_DIA_DIAS_CORRIDOS = 'PercentualAoDiaDiasCorridos';
    case PERCENTUAL_AO_MES_DIAS_CORRIDOS = 'PercentualAoMesDiasCorridos';
    case PERCENTUAL_AO_ANO_DIAS_CORRIDOS = 'PercentualAoAnoDiasCorridos';
    case VALOR_DIAS_UTEIS = 'ValorDiasUteis';
    case PERCENTUAL_AO_DIA_DIAS_UTEIS = 'PercentualAoDiaDiasUteis';
    case PERCENTUAL_AO_MES_DIAS_UTEIS = 'PercentualAoMesDiasUteis';
    case PERCENTUAL_AO_ANO_DIAS_UTEIS = 'PercentualAoAnoDiasUteis';
}
