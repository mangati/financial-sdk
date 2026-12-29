<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types\Cobranca;

enum StatusBoleto: int
{
    case ABERTO = 1;
    case VENCIDO = 2;
    case CANCELADO = 3;
    case PAGO = 4;
}
