<?php

declare(strict_types=1);

namespace SWMaps\Tests\Unit\Migration;

use PHPUnit\Framework\TestCase;
use SWMaps\Core\Migration\MapPressConverter;
use SWMaps\Core\Migration\MigrationSource;

final class MapPressConverterTest extends TestCase
{
    /** @param array<string, mixed> $obj */
    private static function convert(array $obj, string $title = ''): \SWMaps\Core\Migration\ConvertedMap
    {
        return (new MapPressConverter())->convert(3, ['title' => $title, 'obj' => json_encode($obj)]);
    }

    public function testPointsTakeTheirBodyAndDropCoordinateTitles(): void
    {
        $map = self::convert([
            'center' => ['lat' => 51.0, 'lng' => 13.0],
            'zoom' => 8,
            'height' => '350px',
            'pois' => [
                ['title' => '50.729602,12.498826', 'body' => '<p><strong>Zwickau</strong></p><p>Zentrum<br>Markt</p>', 'point' => ['lat' => 50.7296, 'lng' => 12.4988]],
                ['title' => 'Dresden', 'body' => '', 'address' => 'Dresden, Germany', 'point' => ['lat' => 51.04, 'lng' => 13.72], 'iconid' => 'blue-dot', 'images' => [['url' => 'x']], 'kml' => ['url' => 'x']],
                ['title' => 'Ohne Punkt', 'point' => null],
            ],
        ], 'Sachsen');

        self::assertSame(MigrationSource::MapPress, (new MapPressConverter())->source());
        self::assertSame('Sachsen', $map->title);
        self::assertSame(['center' => [13.0, 51.0], 'zoom' => 8.0, 'autoBounds' => false], $map->package['viewport']);
        self::assertSame(['height' => 350], $map->package['settings']);
        $features = $map->package['layers'][0]['features'];
        self::assertCount(2, $features);
        self::assertSame('mappress-poi-1', $features[0]['external_id']);
        self::assertSame(['title' => '', 'description' => "Zwickau\nZentrum\nMarkt", 'address' => ''], $features[0]['properties']);
        self::assertSame(['title' => 'Dresden', 'description' => '', 'address' => 'Dresden, Germany'], $features[1]['properties']);
        self::assertSame([
            'html_removed' => 1,
            'image_not_migrated' => 1,
            'icon_not_migrated' => 1,
            'kml_not_migrated' => 1,
            'invalid_geometry' => 1,
        ], $map->notices);
    }

    public function testShapes(): void
    {
        $style = ['strokeColor' => '#FF0000', 'strokeOpacity' => 0.8, 'strokeWeight' => 3, 'fillColor' => '#00FF00', 'fillOpacity' => 0.2];
        $map = self::convert(['pois' => [
            ['type' => 'polyline', 'title' => 'Weg', 'poly' => ['path' => [['lat' => 51, 'lng' => 13], ['lat' => 51.1, 'lng' => 13.1]]] + $style],
            ['type' => 'polygon', 'title' => 'Fläche', 'poly' => ['paths' => [[['lat' => 51, 'lng' => 13], ['lat' => 51, 'lng' => 13.1], ['lat' => 51.1, 'lng' => 13.1]]]] + $style],
            ['type' => 'circle', 'point' => ['lat' => 51, 'lng' => 13], 'poly' => ['radius' => 500] + $style],
            ['type' => 'rectangle', 'viewport' => ['sw' => ['lat' => 51, 'lng' => 13], 'ne' => ['lat' => 51.1, 'lng' => 13.1]], 'poly' => $style],
            ['type' => 'polygon', 'poly' => ['paths' => 'broken']],
            ['type' => 'rectangle', 'viewport' => null],
        ]]);

        $features = $map->package['layers'][0]['features'];
        self::assertSame(['LineString', 'Polygon', 'Polygon', 'Polygon'], array_map(static fn (array $f): string => $f['geometry']['type'], $features));
        self::assertSame(['color' => '#ff0000', 'opacity' => 0.8, 'weight' => 3], $features[0]['style']);
        self::assertSame(['color' => '#ff0000', 'fillColor' => '#00ff00', 'opacity' => 0.8, 'fillOpacity' => 0.2, 'weight' => 3], $features[1]['style']);
        self::assertCount(4, $features[1]['geometry']['coordinates'][0]);
        self::assertCount(65, $features[2]['geometry']['coordinates'][0]);
        self::assertSame([[13.0, 51.0], [13.1, 51.0], [13.1, 51.1], [13.0, 51.1], [13.0, 51.0]], $features[3]['geometry']['coordinates'][0]);
        self::assertSame(['shape_approximated' => 2, 'invalid_geometry' => 2], $map->notices);
    }

    public function testBrokenDataGivesAnEmptyMapWithTheFallbackTitle(): void
    {
        $map = (new MapPressConverter())->convert(9, ['title' => null, 'obj' => '{broken']);

        self::assertSame('MapPress #9', $map->title);
        self::assertSame([], $map->package['viewport']);
        self::assertSame(0, $map->features);
    }

    public function testUsesTheTitleInsideTheMapDataWhenTheColumnIsEmpty(): void
    {
        self::assertSame('Innen', self::convert(['title' => 'Innen'])->title);
    }
}
