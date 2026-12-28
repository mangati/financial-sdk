<?php

declare(strict_types=1);

namespace Mangati\Financial\Token;

use DateTimeImmutable;
use SensitiveParameter;

/** Um token de acesso OAuth2 e até quando pode ser usado. */
final class AccessToken
{
    public function __construct(
        #[SensitiveParameter]
        public readonly string $value,
        public readonly DateTimeImmutable $expiresAt,
    ) {
    }
}
