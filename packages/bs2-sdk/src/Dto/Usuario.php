<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto;

use SensitiveParameter;

/** O usuário e a senha, para as aplicações que obtêm o token com eles. */
final class Usuario
{
    public function __construct(
        public readonly string $login,
        #[SensitiveParameter]
        public readonly string $senha,
    ) {
    }
}
