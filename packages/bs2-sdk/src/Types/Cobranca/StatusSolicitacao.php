<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types\Cobranca;

enum StatusSolicitacao: int
{
    case AGUARDANDO = 1;
    case REPROVADO = 2;
    case APROVADA = 3;
}
