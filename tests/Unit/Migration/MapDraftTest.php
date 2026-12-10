<?php

declare(strict_types=1);

namespace SWMaps\Tests\Unit\Migration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SWMaps\Core\Domain\Geometry;
use SWMaps\Core\Migration\MapDraft;
use SWMaps\Core\Migration\MigrationSource;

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

    /** @return array<string, mixed> geometry of the only feature */
    private static function circleGeometry(float $lat, float $lon, float $radius): array
    {
        $draft = new MapDraft(MigrationSource::MapPress);
        $draft->circle('c', $lat, $lon, $radius, ['title' => 'Kreis']);
        $features = $draft->finish(1, 'Karte')->package['layers'][0]['features'];
        self::assertCount(1, $features);
        Geometry::fromArray($features[0]['geometry']);

        return $features[0]['geometry'];
    }

    public function testCircleWithinRangeStaysAPolygon(): void
    {
        $geometry = self::circleGeometry(51.0, 13.0, 1000);
        self::assertSame('Polygon', $geometry['type']);
        self::assertCount(65, $geometry['coordinates'][0]);
    }

    /** @return iterable<string, array{float}> */
    public static function antimeridian(): iterable
    {
        yield 'east of 180' => [179.999];
        yield 'west of -180' => [-179.999];
    }

    #[DataProvider('antimeridian')]
    public function testCircleAcrossTheAntimeridianIsSplit(float $lon): void
    {
        $geometry = self::circleGeometry(0.0, $lon, 1000);
        self::assertSame('MultiPolygon', $geometry['type']);
        self::assertCount(2, $geometry['coordinates']);
        foreach ($geometry['coordinates'] as [$ring]) {
            self::assertSame($ring[0], $ring[count($ring) - 1]);
            $lons = array_column($ring, 0);
            self::assertLessThanOrEqual(180, max(array_map('abs', $lons)));
            self::assertSame(180.0, max(array_map('abs', $lons)));
        }
    }

    public function testCircleNearThePoleIsClampedAndHugeCirclesAreRejected(): void
    {
        foreach ([85.0, -85.0] as $lat) {
            $geometry = self::circleGeometry($lat, 10.0, 10000);
            $lats = array_map('abs', array_column($geometry['coordinates'][0], 1));
            self::assertSame(85.0511287, max($lats));
        }

        $draft = new MapDraft(MigrationSource::MapPress);
        $draft->circle('c', 80, 0, 5_000_000, []);
        $map = $draft->finish(1, 'Karte');
        self::assertSame([], $map->package['layers'][0]['features']);
    }

    public function testRectangleKeepsItsEdgesAndSplitsAtTheAntimeridian(): void
    {
        $draft = new MapDraft(MigrationSource::MapPress);
        $draft->rectangle('a', 51.2, 13.0, 51.0, 13.4, []);
        $draft->rectangle('b', 0, 179, 1, -179, []);
        $features = $draft->finish(1, 'Karte')->package['layers'][0]['features'];
        self::assertSame([[13.0, 51.0], [13.4, 51.0], [13.4, 51.2], [13.0, 51.2], [13.0, 51.0]], $features[0]['geometry']['coordinates'][0]);
        self::assertSame('MultiPolygon', $features[1]['geometry']['type']);
        Geometry::fromArray($features[1]['geometry']);
        [[$west], [$east]] = $features[1]['geometry']['coordinates'];
        self::assertSame([179.0, 180.0], [min(array_column($west, 0)), max(array_column($west, 0))]);
        self::assertSame([-180.0, -179.0], [min(array_column($east, 0)), max(array_column($east, 0))]);
    }
}
