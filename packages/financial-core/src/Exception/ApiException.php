<?php

declare(strict_types=1);

namespace Mangati\Financial\Exception;

use RuntimeException;
use Throwable;

/**
 * O provedor recusou a requisição, não respondeu ou respondeu algo inválido.
 *
 * O corpo da resposta fica fora da mensagem porque pode ter dados pessoais:
 * cuidado ao gravá-lo em logs.
 */
final class ApiException extends RuntimeException
{
    /**
     * @param string $detail o motivo, sem o nome do provedor
     * @param int|null $statusCode null quando não houve resposta
     * @param bool $isUncertain se o provedor pode ter feito o que foi pedido, já que
     *     a confirmação não veio: consulte antes de tentar de novo
     */
    public function __construct(
        public readonly string $provider,
        public readonly string $detail,
        public readonly ?int $statusCode = null,
        public readonly ?string $body = null,
        public readonly bool $isUncertain = false,
        ?Throwable $previous = null,
    ) {
        parent::__construct(sprintf('%s: %s', $provider, $detail), previous: $previous);
    }

    /** O mesmo erro, quando nada do que foi pedido pode ter sido feito. */
    public function asCertain(): self
    {
        return new self($this->provider, $this->detail, $this->statusCode, $this->body, previous: $this);
    }
}
