<?php

declare(strict_types=1);

namespace Mangati\Woovi\Types;

/** As situações conhecidas de uma cobrança; a API pode devolver outras. */
enum ChargeStatus: string
{
    case ACTIVE = 'ACTIVE';
    case COMPLETED = 'COMPLETED';
    case EXPIRED = 'EXPIRED';
}
