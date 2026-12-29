<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto;

use InvalidArgumentException;
use Mangati\Bs2\Token\RefreshTokenStoreInterface;
use SensitiveParameter;

/**
 * As credenciais da aplicação cadastrada no BS2.
 *
 * O Boleto Híbrido e o Pix só precisam do client id e do secret. A Cobrança
 * também precisa do refresh token ou do usuário.
 */
final class Credenciais
{
    /** @param string|null $userAgent o código que o BS2 envia à empresa, exigido em produção */
    public function __construct(
        public readonly string $clientId,
        #[SensitiveParameter]
        public readonly string $clientSecret,
        public readonly string $scope,
        public readonly ?string $userAgent = null,
        public readonly ?RefreshTokenStoreInterface $refreshTokens = null,
        public readonly ?Usuario $usuario = null,
    ) {
        if (null !== $refreshTokens && null !== $usuario) {
            throw new InvalidArgumentException('Informe o refresh token ou o usuário, não os dois.');
        }
    }
}
