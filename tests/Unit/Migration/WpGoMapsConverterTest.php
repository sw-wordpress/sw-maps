<?php

declare(strict_types=1);

namespace SWMaps\Tests\Unit\Migration;

use PHPUnit\Framework\TestCase;
use SWMaps\Core\Migration\MigrationSource;
use SWMaps\Core\Migration\WpGoMapsConverter;

final class WpGoMapsConverterTest extends TestCase
{
    /** @return array<string, mixed> */
    private function raw(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Sachsen',
            'lat' => '51.0473',
            'lng' => '13.0067',
            'zoom' => '10',
            'height' => '450',
            'kml' => '',
            'unsupported' => 0,
            'markers' => [],
            'polygons' => [],
            'polylines' => [],
            'circles' => [],
            'rectangles' => [],
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function features(array $package): array
    {
        return $package['layers'][0]['features'];
    }

    public function testMapsTitleViewAndHeight(): void
    {
        $map = (new WpGoMapsConverter())->convert(4, $this->raw());

        self::assertSame(MigrationSource::WpGoMaps, (new WpGoMapsConverter())->source());
        self::assertSame(4, $map->sourceId);
        self::assertSame('Sachsen', $map->title);
        self::assertSame('Sachsen', $map->package['layers'][0]['title']);
        self::assertSame(['center' => [13.0067, 51.0473], 'zoom' => 10.0, 'autoBounds' => false], $map->package['viewport']);
        self::assertSame(['height' => 450], $map->package['settings']);
        self::assertSame([], $map->notices);
    }

    public function testFallsBackToThePluginNameAndIgnoresInvalidViewAndHeight(): void
    {
        $map = (new WpGoMapsConverter())->convert(7, $this->raw(['title' => '  ', 'lat' => 'x', 'height' => '50']));

        self::assertSame('WP Go Maps #7', $map->title);
        self::assertSame([], $map->package['viewport']);
        self::assertSame([], $map->package['settings']);
    }

    public function testZoomIsClampedAndOutOfRangeCentresAreIgnored(): void
    {
        $map = (new WpGoMapsConverter())->convert(1, $this->raw(['zoom' => 21]));
        self::assertSame(19.0, $map->package['viewport']['zoom']);

        $map = (new WpGoMapsConverter())->convert(1, $this->raw(['lat' => '95', 'zoom' => null]));
        self::assertSame([], $map->package['viewport']);
    }

    public function testMarkersKeepTextAndCountWhatIsLeftOut(): void
    {
        $map = (new WpGoMapsConverter())->convert(1, $this->raw([
            'markers' => [
                ['id' => '2', 'title' => '', 'address' => 'Petersstraße 26, Leipzig', 'description' => '<p>Mitte&amp;Markt</p>', 'link' => 'https://example.org', 'lat' => '51.338', 'lng' => '12.374', 'approved' => '1', 'category' => '0', 'pic' => '', 'icon' => ''],
                ['id' => '3', 'title' => 'Bild', 'address' => '51.05, 13.70', 'description' => '', 'link' => 'javascript:alert(1)', 'lat' => '51.05', 'lng' => '13.70', 'approved' => '1', 'category' => '2,3', 'pic' => 'https://example.org/a.jpg', 'icon' => 'https://example.org/i.png'],
                ['id' => '4', 'title' => 'Neu', 'lat' => '51', 'lng' => '13', 'approved' => '0'],
                ['id' => '5', 'title' => 'Kaputt', 'lat' => '', 'lng' => '13'],
                'no row',
            ],
        ]));

        $features = self::features($map->package);
        self::assertCount(2, $features);
        self::assertSame('wpgmza-marker-2', $features[0]['external_id']);
        self::assertSame(['type' => 'Point', 'coordinates' => [12.374, 51.338]], $features[0]['geometry']);
        self::assertSame(['title' => '', 'description' => 'Mitte&Markt', 'address' => 'Petersstraße 26, Leipzig', 'link' => 'https://example.org'], $features[0]['properties']);
        self::assertSame('', $features[1]['properties']['address'], 'coordinates as address carry no information');
        self::assertArrayNotHasKey('link', $features[1]['properties']);
        self::assertSame([
            'html_removed' => 1,
            'image_not_migrated' => 1,
            'icon_not_migrated' => 1,
            'categories_not_migrated' => 1,
            'link_dropped' => 1,
            'unapproved_skipped' => 1,
            'invalid_geometry' => 1,
        ], $map->notices);
        self::assertSame(2, $map->features);
        self::assertSame(2, $map->skipped());
    }

    public function testShapesKeepTheirStyle(): void
    {
        $map = (new WpGoMapsConverter())->convert(1, $this->raw([
            'polygons' => [
                ['id' => '1', 'name' => 'Dreieck', 'polydata' => '[{"lat":51.05,"lng":12.69},{"lat":51.07,"lng":12.90},{"lat":50.95,"lng":12.81}]', 'innerpolydata' => '', 'linecolor' => '#0007CC', 'lineopacity' => '0.75', 'fillcolor' => '#ff0800', 'opacity' => '0.5', 'linethickness' => '6', 'description' => 'Fläche', 'link' => ''],
                ['id' => '2', 'name' => '', 'title' => 'Alt', 'polydata' => '(51.0, 12.0),(51.0, 12.5),(50.5, 12.5),(50.5, 12.0)', 'innerpolydata' => '(50.9, 12.1),(50.9, 12.2),(50.8, 12.2)', 'linecolor' => '#abc', 'fillcolor' => '#abc', 'linethickness' => '40'],
                ['id' => '3', 'polydata' => 'kaputt'],
            ],
            'polylines' => [
                ['id' => '1', 'name' => 'Linie', 'polydata' => '[{"lat":51.31,"lng":12.50},{"lat":51.06,"lng":13.61}]', 'linecolor' => 'grey', 'linethickness' => '4', 'opacity' => '0.5'],
            ],
        ]));

        $features = self::features($map->package);
        self::assertCount(3, $features);
        self::assertSame('Polygon', $features[0]['geometry']['type']);
        self::assertSame([12.69, 51.05], $features[0]['geometry']['coordinates'][0][0]);
        self::assertSame($features[0]['geometry']['coordinates'][0][0], $features[0]['geometry']['coordinates'][0][3], 'ring is closed');
        self::assertSame(['color' => '#0007cc', 'fillColor' => '#ff0800', 'opacity' => 0.75, 'fillOpacity' => 0.5, 'weight' => 6], $features[0]['style']);
        self::assertSame(['title' => 'Dreieck', 'description' => 'Fläche', 'address' => ''], $features[0]['properties']);
        self::assertCount(2, $features[1]['geometry']['coordinates'], 'legacy text format with a hole');
        self::assertSame([12.0, 51.0], $features[1]['geometry']['coordinates'][0][0]);
        self::assertSame('Alt', $features[1]['properties']['title']);
        self::assertSame(['color' => '#aabbcc', 'weight' => 20], $features[1]['style']);
        self::assertSame('LineString', $features[2]['geometry']['type']);
        self::assertSame(['opacity' => 0.5, 'weight' => 4], $features[2]['style']);
        self::assertSame(['invalid_geometry' => 1], $map->notices);
    }

    public function testCirclesAndRectanglesBecomePolygons(): void
    {
        $map = (new WpGoMapsConverter())->convert(1, $this->raw([
            'circles' => [
                ['id' => '1', 'name' => 'Kreis', 'lat' => '51', 'lng' => '13', 'radius' => '2', 'color' => '#00ff00', 'opacity' => '0.3', 'linecolor' => '#00ff00', 'lineopacity' => '1', 'linethickness' => '2'],
                ['id' => '2', 'lat' => '51', 'lng' => '13', 'radius' => '0'],
            ],
            'rectangles' => [
                ['id' => '1', 'name' => 'Rechteck', 'lat1' => '51.2', 'lng1' => '13.0', 'lat2' => '51.0', 'lng2' => '13.4'],
                ['id' => '2', 'lat1' => null, 'lng1' => '13', 'lat2' => '51', 'lng2' => '13'],
            ],
        ]));

        $features = self::features($map->package);
        self::assertCount(2, $features);
        $ring = $features[0]['geometry']['coordinates'][0];
        self::assertCount(65, $ring);
        self::assertEqualsWithDelta(51 + 2000 / 111320, $ring[16][1], 1e-6, 'radius in kilometres');
        self::assertSame(['color' => '#00ff00', 'opacity' => 1.0, 'fillOpacity' => 0.3, 'weight' => 2], $features[0]['style']);
        self::assertSame([[13.0, 51.0], [13.4, 51.0], [13.4, 51.2], [13.0, 51.2], [13.0, 51.0]], $features[1]['geometry']['coordinates'][0]);
        self::assertSame(['shape_approximated' => 2, 'invalid_geometry' => 2], $map->notices);
    }

    public function testKmlAndUnsupportedObjectsAreReported(): void
    {
        $map = (new WpGoMapsConverter())->convert(1, $this->raw(['kml' => 'https://example.org/a.kml', 'unsupported' => 3, 'markers' => 'broken']));

        self::assertSame(['kml_not_migrated' => 1, 'unsupported_objects' => 3], $map->notices);
        self::assertSame(0, $map->features);
    }

    public function testLongTextsAreShortened(): void
    {
        $map = (new WpGoMapsConverter())->convert(1, $this->raw([
            'markers' => [['id' => '1', 'title' => str_repeat('a', 250), 'description' => str_repeat('b', 2100), 'lat' => '51', 'lng' => '13']],
        ]));

        $properties = self::features($map->package)[0]['properties'];
        self::assertSame(200, mb_strlen($properties['title']));
        self::assertStringEndsWith('…', $properties['title']);
        self::assertSame(2000, mb_strlen($properties['description']));
        self::assertSame(['text_shortened' => 2], $map->notices);
    }
}
