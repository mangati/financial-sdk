<?php

declare(strict_types=1);

namespace Mangati\Woovi\Types;

/** Cada ambiente tem suas próprias contas e AppIDs. */
enum Environment: string
{
    case SANDBOX = 'sandbox';
    case PRODUCTION = 'production';

    public function apiUrl(): string
    {
        return match ($this) {
            self::SANDBOX => 'https://api.woovi-sandbox.com',
            self::PRODUCTION => 'https://api.woovi.com',
        };
    }
}
