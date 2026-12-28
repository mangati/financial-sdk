<?php

declare(strict_types=1);

namespace Mangati\Financial\Tests;

use InvalidArgumentException;
use Mangati\Financial\Util\Data;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DataTest extends TestCase
{
    public function testFieldsOfAnotherTypeAreIgnored(): void
    {
        $data = ['s' => 1, 'i' => '1', 'o' => 'x', 'd' => 'nada', 'v' => 'abc', 'empty' => ''];

        $this->assertNull(Data::string($data, 's'));
        $this->assertNull(Data::string($data, 'empty'));
        $this->assertNull(Data::int($data, 'i'));
        $this->assertSame([], Data::object($data, 'o'));
        $this->assertNull(Data::date($data, 'd'));
        $this->assertNull(Data::decimal($data, 'v'));
        $this->assertNull(Data::decimal($data, 'missing'));
    }

    #[DataProvider('dates')]
    public function testDatesWithoutTimezoneAreInBrasilia(string $text, string $expected): void
    {
        $this->assertSame($expected, Data::date(['d' => $text], 'd')?->format(DATE_ATOM));
    }

    /** @return iterable<array{string, string}> */
    public static function dates(): iterable
    {
        yield ['2026-12-03', '2026-12-03T00:00:00-03:00'];
        yield ['2026-12-03T10:17:23.6320905', '2026-12-03T10:17:23-03:00'];
        yield ['2026-12-03T10:17:23.632Z', '2026-12-03T10:17:23+00:00'];
    }

    public function testDecimals(): void
    {
        $this->assertSame('10.50', Data::decimal(['v' => 10.5], 'v'));
        $this->assertSame('10.71', Data::decimal(['v' => '10.71'], 'v'));
        $this->assertSame('{"v":10.55}', json_encode(['v' => Data::number('10.55')]));

        $this->expectException(InvalidArgumentException::class);
        Data::number('10,50');
    }
}
