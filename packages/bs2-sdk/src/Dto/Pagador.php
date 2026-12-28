<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto;

use Mangati\Bs2\Types\TipoDocumento;
use Mangati\Financial\Util\Data;

final class Pagador
{
    /** @param string $documento só os números */
    public function __construct(
        public readonly string $documento,
        public readonly TipoDocumento $tipoDocumento,
        public readonly string $nome,
        public readonly ?string $email = null,
        public readonly ?string $cep = null,
        public readonly ?string $logradouro = null,
        public readonly ?string $numero = null,
        public readonly ?string $complemento = null,
        public readonly ?string $bairro = null,
        public readonly ?string $cidade = null,
        public readonly ?string $estado = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return Data::filled(['tipoDocumento' => $this->tipoDocumento->value] + get_object_vars($this));
    }
}
