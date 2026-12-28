<?php

declare(strict_types=1);

namespace Mangati\Woovi\Types;

/** Os eventos das cobranças. */
enum WebhookEvent: string
{
    case CHARGE_CREATED = 'OPENPIX:CHARGE_CREATED';
    case CHARGE_COMPLETED = 'OPENPIX:CHARGE_COMPLETED';
    case CHARGE_EXPIRED = 'OPENPIX:CHARGE_EXPIRED';
}
