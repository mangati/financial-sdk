<?php

declare(strict_types=1);

namespace Mangati\Inter\Types;

enum TipoPessoa: string
{
    case FISICA = 'FISICA';
    case JURIDICA = 'JURIDICA';
}
