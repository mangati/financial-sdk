<?php

declare(strict_types=1);

namespace Mangati\Financial\Token;

use Mangati\Financial\Clock\SystemClock;
use Psr\Clock\ClockInterface;

/** Guarda os tokens só neste processo. */
final class InMemoryTokenStore implements TokenStoreInterface
{
    /** @var array<string, AccessToken> */
    private array $tokens = [];

    public function __construct(private readonly ClockInterface $clock = new SystemClock())
    {
    }

    public function get(string $key, callable $create): AccessToken
    {
        $token = $this->tokens[$key] ?? null;
        if (null === $token || $token->expiresAt <= $this->clock->now()) {
            $token = $this->tokens[$key] = $create();
        }

        return $token;
    }

    public function delete(string $key): void
    {
        unset($this->tokens[$key]);
    }
}
