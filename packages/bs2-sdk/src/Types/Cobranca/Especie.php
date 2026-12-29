<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types\Cobranca;

enum Especie: string
{
    case DUPLICATA_MERCANTIL = '0';
    case DUPLICATA_DE_SERVICO = '6';
    case OUTROS = '9';
}
