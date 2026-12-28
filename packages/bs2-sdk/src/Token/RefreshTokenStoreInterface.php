<?php

declare(strict_types=1);

namespace Mangati\Bs2\Token;

/**
 * Onde fica o refresh token da aplicação, que muda a cada uso e vale 48 horas.
 *
 * Guarde-o criptografado e em um lugar permanente, não em cache: se ele se
 * perder ou vencer, só gerando outro no BS2 Empresas.
 */
interface RefreshTokenStoreInterface
{
    /** O último refresh token: o gerado no BS2 Empresas, na primeira vez. */
    public function get(): string;

    public function save(string $refreshToken): void;
}
