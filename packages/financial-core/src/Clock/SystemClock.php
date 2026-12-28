<?php

declare(strict_types=1);

namespace Mangati\Financial\Clock;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/** O relógio do sistema, usado quando nenhum outro é informado. */
final class SystemClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
