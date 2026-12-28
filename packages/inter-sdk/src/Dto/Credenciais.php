<?php

declare(strict_types=1);

namespace Mangati\Inter\Dto;

use SensitiveParameter;

/** As credenciais da aplicação criada no Inter Empresas, com o certificado que ele emite. */
final class Credenciais
{
    /**
     * @param string $certificado caminho do certificado (.crt, PEM)
     * @param string $chavePrivada caminho da chave privada (.key, PEM)
     * @param string|null $contaCorrente só os números, com o dígito; necessária quando a aplicação atende várias contas
     */
    public function __construct(
        public readonly string $clientId,
        #[SensitiveParameter]
        public readonly string $clientSecret,
        public readonly string $certificado,
        public readonly string $chavePrivada,
        public readonly ?string $contaCorrente = null,
    ) {
    }
}
