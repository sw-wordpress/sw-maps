<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/**
 * Converts a WP Go Maps map (tables wp_wpgmza*) as read by the WordPress adapter. Positions in WP Go Maps are
 * latitude first; circle radii are kilometres.
 *
 * Expected raw keys: title, lat, lng, zoom, height, kml, unsupported (count) and the lists markers, polygons,
 * polylines, circles, rectangles with the column values of the source tables (see WpGoMapsReader).
 */
final class WpGoMapsConverter implements ConverterInterface
{
    public function source(): MigrationSource
    {
        return MigrationSource::WpGoMaps;
    }

    public function convert(int $id, array $raw): ConvertedMap
    {
        $draft = new MapDraft($this->source());
        $draft->view($raw['lat'] ?? null, $raw['lng'] ?? null, $raw['zoom'] ?? null);
        $draft->height($raw['height'] ?? null);
        if (is_string($raw['kml'] ?? null) && trim($raw['kml']) !== '') {
            $draft->notice(MigrationNotice::KmlNotMigrated);
        }
        $draft->notice(MigrationNotice::UnsupportedObjects, is_int($raw['unsupported'] ?? null) ? $raw['unsupported'] : 0);

        foreach (self::rows($raw, 'markers') as $m) {
            if ((string) ($m['approved'] ?? '1') === '0') {
                $draft->notice(MigrationNotice::UnapprovedSkipped);
                continue;
            }
            if (self::filled($m['pic'] ?? null)) {
                $draft->notice(MigrationNotice::ImageNotMigrated);
            }
            if (self::filled($m['icon'] ?? null)) {
                $draft->notice(MigrationNotice::IconNotMigrated);
            }
            if (self::filled($m['category'] ?? null) && (string) $m['category'] !== '0') {
                $draft->notice(MigrationNotice::CategoriesNotMigrated);
            }
            $draft->point('wpgmza-marker-' . self::id($m), $m['lat'] ?? null, $m['lng'] ?? null, self::text($m, 'title'));
        }
        foreach (self::rows($raw, 'polygons') as $p) {
            $rings = [MapDraft::path($p['polydata'] ?? null)];
            $hole = MapDraft::path($p['innerpolydata'] ?? null);
            if (count($hole) >= 3) {
                $rings[] = $hole;
            }
            $style = $draft->style($p['linecolor'] ?? null, $p['fillcolor'] ?? null, $p['lineopacity'] ?? null, $p['opacity'] ?? null, $p['linethickness'] ?? null);
            $draft->polygon('wpgmza-polygon-' . self::id($p), $rings, self::text($p, 'name'), $style);
        }
        foreach (self::rows($raw, 'polylines') as $l) {
            $style = $draft->style($l['linecolor'] ?? null, null, $l['opacity'] ?? null, null, $l['linethickness'] ?? null);
            $draft->line('wpgmza-polyline-' . self::id($l), MapDraft::path($l['polydata'] ?? null), self::text($l, 'name'), $style);
        }
        foreach (self::rows($raw, 'circles') as $c) {
            $radius = MapDraft::number($c['radius'] ?? null);
            $style = $draft->style($c['linecolor'] ?? null, $c['color'] ?? null, $c['lineopacity'] ?? null, $c['opacity'] ?? null, $c['linethickness'] ?? null);
            $draft->circle('wpgmza-circle-' . self::id($c), $c['lat'] ?? null, $c['lng'] ?? null, $radius === null ? null : $radius * 1000, self::text($c, 'name'), $style);
        }
        foreach (self::rows($raw, 'rectangles') as $r) {
            $style = $draft->style($r['linecolor'] ?? null, $r['color'] ?? null, $r['lineopacity'] ?? null, $r['opacity'] ?? null, $r['linethickness'] ?? null);
            // cornerA is the north-west, cornerB the south-east corner.
            $draft->rectangle('wpgmza-rectangle-' . self::id($r), $r['lat2'] ?? null, $r['lng1'] ?? null, $r['lat1'] ?? null, $r['lng2'] ?? null, self::text($r, 'name'), $style);
        }

        return $draft->finish($id, $raw['title'] ?? '');
    }

    /**
     * @param array<string, mixed> $raw
     * @return list<array<string, mixed>>
     */
    private static function rows(array $raw, string $key): array
    {
        $rows = $raw[$key] ?? [];
        if (!is_array($rows)) {
            return [];
        }

        return array_values(array_filter($rows, 'is_array'));
    }

    /**
     * @param array<string, mixed> $row
     * @return array{title: mixed, description: mixed, address: mixed, link: mixed}
     */
    private static function text(array $row, string $titleKey): array
    {
        $title = $row[$titleKey] ?? '';
        if (!self::filled($title)) {
            $title = $row['title'] ?? '';
        }

        return [
            'title' => $title,
            'description' => $row['description'] ?? '',
            'address' => $row['address'] ?? '',
            'link' => $row['link'] ?? '',
        ];
    }

    /** @param array<string, mixed> $row */
    private static function id(array $row): int
    {
        return (int) MapDraft::number($row['id'] ?? 0);
    }

    private static function filled(mixed $value): bool
    {
        return (is_string($value) && trim($value) !== '') || is_int($value);
    }
}
