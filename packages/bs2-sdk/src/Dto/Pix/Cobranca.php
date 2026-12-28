<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto\Pix;

use Mangati\Bs2\Types\Pix\StatusCobranca;
use Mangati\Financial\Util\Data;

/** Uma cobrança Pix criada ou consultada. */
final class Cobranca
{
    /**
     * @param StatusCobranca|null $status null quando não é um dos conhecidos: veja em $dados
     * @param string|null $valor o original, sem multa nem juros: o que foi pago está em $pix
     * @param string|null $qrCode o Pix Copia e Cola; só vem em criarCobranca()
     * @param list<Pix> $pix os pagamentos; só vêm em consultarCobranca()
     * @param array<mixed> $dados a resposta completa da API
     */
    public function __construct(
        public readonly string $txId,
        public readonly ?StatusCobranca $status,
        public readonly ?string $valor,
        public readonly ?string $qrCode,
        public readonly array $pix,
        public readonly array $dados,
    ) {
    }

    /** @param array<mixed> $dados */
    public static function fromArray(string $txId, array $dados): self
    {
        return new self(
            $txId,
            StatusCobranca::tryFrom(Data::string($dados, 'status') ?? ''),
            Data::decimal(Data::object($dados, 'valor'), 'original'),
            Data::string($dados, 'qrCode'),
            array_map(
                Pix::fromArray(...),
                array_values(array_filter(Data::object($dados, 'pix'), is_array(...))),
            ),
            $dados,
        );
    }
}
