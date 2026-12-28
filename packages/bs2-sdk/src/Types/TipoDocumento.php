<?php

declare(strict_types=1);

namespace Mangati\Bs2\Types;

enum TipoDocumento: string
{
    case CPF = 'Cpf';
    case CNPJ = 'Cnpj';
}
