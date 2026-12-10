<?php

declare(strict_types=1);

namespace SWMaps\Tests\Unit\Migration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SWMaps\Core\Migration\MapDraft;

final class MapDraftTest extends TestCase
{
    /** @return iterable<string, array{mixed, ?string}> */
    public static function colors(): iterable
    {
        yield 'long' => ['#A1B2C3', '#a1b2c3'];
        yield 'short' => ['#abc', '#aabbcc'];
        yield 'no hash' => ['ff0000', '#ff0000'];
        yield 'name' => ['red', null];
        yield 'not a string' => [123, null];
    }

    #[DataProvider('colors')]
    public function testColor(mixed $input, ?string $expected): void
    {
        self::assertSame($expected, MapDraft::color($input));
    }

    public function testNumber(): void
    {
        self::assertSame(1.5, MapDraft::number(' 1.5 '));
        self::assertSame(2.0, MapDraft::number(2));
        self::assertNull(MapDraft::number('1,5'));
        self::assertNull(MapDraft::number(INF));
        self::assertNull(MapDraft::number(null));
    }

    public function testPath(): void
    {
        self::assertSame([[13.0, 51.0]], MapDraft::path([['lat' => '51', 'lng' => 13]]));
        self::assertSame([[13.5, -51.25]], MapDraft::path('(-51.25, 13.5)'));
        self::assertSame([], MapDraft::path([['lat' => 51]]));
        self::assertSame([], MapDraft::path(''));
        self::assertSame([], MapDraft::path(42));
    }
}
