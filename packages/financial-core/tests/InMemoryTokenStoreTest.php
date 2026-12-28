<?php

declare(strict_types=1);

namespace Mangati\Financial\Tests;

use Mangati\Financial\Token\AccessToken;
use Mangati\Financial\Token\InMemoryTokenStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class InMemoryTokenStoreTest extends TestCase
{
    public function testATokenIsKeptUntilItExpiresOrIsDeleted(): void
    {
        $clock = new MockClock('2026-12-01 10:00:00');
        $store = new InMemoryTokenStore($clock);
        $created = 0;
        $create = static function () use (&$created, $clock): AccessToken {
            return new AccessToken('token-' . ++$created, $clock->now()->modify('+60 seconds'));
        };

        $this->assertSame('token-1', $store->get('a', $create)->value);
        $clock->sleep(59);
        $this->assertSame('token-1', $store->get('a', $create)->value);
        $this->assertSame('token-2', $store->get('b', $create)->value);
        $clock->sleep(1);
        $this->assertSame('token-3', $store->get('a', $create)->value);
        $store->delete('a');
        $this->assertSame('token-4', $store->get('a', $create)->value);
    }
}
