<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto;

use SensitiveParameter;

/** As credenciais da aplicação cadastrada no BS2. */
final class Credenciais
{
    /** @param string|null $userAgent o código que o BS2 envia à empresa, exigido em produção */
    public function __construct(
        public readonly string $clientId,
        #[SensitiveParameter]
        public readonly string $clientSecret,
        public readonly string $scope,
        public readonly ?string $userAgent = null,
    ) {
    }
}
