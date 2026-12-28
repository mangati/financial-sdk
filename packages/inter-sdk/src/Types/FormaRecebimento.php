<?php

declare(strict_types=1);

namespace Mangati\Inter\Types;

enum FormaRecebimento: string
{
    case BOLETO = 'BOLETO';
    case PIX = 'PIX';
}
