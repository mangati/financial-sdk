<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto\Pix;

use DateTimeImmutable;
use Mangati\Financial\Util\Data;

/** Um Pix recebido em uma cobrança. */
final class Pix
{
    /** @param array<mixed> $dados o Pix completo, com o pagador e as devoluções */
    public function __construct(
        public readonly ?string $endToEndId,
        public readonly ?string $valor,
        public readonly ?DateTimeImmutable $horario,
        public readonly array $dados,
    ) {
    }

    /** @param array<mixed> $dados */
    public static function fromArray(array $dados): self
    {
        return new self(
            Data::string($dados, 'endToEndId'),
            Data::decimal($dados, 'valor'),
            Data::date($dados, 'horario'),
            $dados,
        );
    }
}
