<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types\Pix;

enum ModalidadeMulta: string
{
    case VALOR_FIXO = 'ValorFixo';
    case PERCENTUAL = 'Percentual';
}
