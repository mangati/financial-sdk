<?php

declare(strict_types=1);

namespace Mangati\Inter\Dto;

use Mangati\Financial\Util\Data;
use Mangati\Inter\Types\TipoPessoa;

final class Pagador
{
    /**
     * @param string $uf a sigla do estado
     * @param string $cep só os números
     * @param string|null $telefone sem o DDD
     */
    public function __construct(
        public readonly string $cpfCnpj,
        public readonly TipoPessoa $tipoPessoa,
        public readonly string $nome,
        public readonly string $endereco,
        public readonly string $cidade,
        public readonly string $uf,
        public readonly string $cep,
        public readonly ?string $numero = null,
        public readonly ?string $complemento = null,
        public readonly ?string $bairro = null,
        public readonly ?string $email = null,
        public readonly ?string $ddd = null,
        public readonly ?string $telefone = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return Data::filled(['tipoPessoa' => $this->tipoPessoa->value] + get_object_vars($this));
    }
}
