<?php

declare(strict_types=1);

namespace Mangati\AbacatePay\Types;

/** Os eventos das cobranças transparentes. */
enum WebhookEvent: string
{
    case TRANSPARENT_COMPLETED = 'transparent.completed';
    case TRANSPARENT_REFUNDED = 'transparent.refunded';
    case TRANSPARENT_DISPUTED = 'transparent.disputed';
    case TRANSPARENT_LOST = 'transparent.lost';
}
