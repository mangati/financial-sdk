<?php

declare(strict_types=1);

namespace Mangati\AbacatePay\Types;

enum ChargeStatus: string
{
    case PENDING = 'PENDING';
    case EXPIRED = 'EXPIRED';
    case CANCELLED = 'CANCELLED';
    case PAID = 'PAID';
    case UNDER_DISPUTE = 'UNDER_DISPUTE';
    case REFUNDED = 'REFUNDED';
    case REDEEMED = 'REDEEMED';
    case APPROVED = 'APPROVED';
    case FAILED = 'FAILED';
}
