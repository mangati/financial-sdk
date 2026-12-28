<?php

declare(strict_types=1);

namespace Mangati\Bs2\Dto\Cobranca;

use Mangati\Bs2\Types\Cobranca\StatusSolicitacao;
use Mangati\Financial\Util\Data;

/** Um pedido de cancelamento ou de novo vencimento, que o BS2 aprova ou reprova. */
final class Solicitacao
{
    /**
     * @param StatusSolicitacao|null $status null quando não é um dos conhecidos: veja em $dados
     * @param array<mixed> $dados a resposta completa da API
     */
    public function __construct(
        public readonly ?string $id,
        public readonly ?StatusSolicitacao $status,
        public readonly array $dados,
    ) {
    }

    /** @param array<mixed> $dados */
    public static function fromArray(array $dados): self
    {
        return new self(
            Data::string($dados, 'solicitacaoId'),
            StatusSolicitacao::tryFrom(Data::int($dados, 'status') ?? 0),
            $dados,
        );
    }
}
