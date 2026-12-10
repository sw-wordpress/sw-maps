<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/**
 * Converts a MapPress map (table mapp_maps, JSON column obj). POIs are markers or shapes (type polyline, polygon,
 * circle, rectangle). Expected raw keys: title (map title column) and obj (the JSON text).
 */
final class MapPressConverter implements ConverterInterface
{
    public function source(): MigrationSource
    {
        return MigrationSource::MapPress;
    }

    public function convert(int $id, array $raw): ConvertedMap
    {
        $draft = new MapDraft($this->source());
        $obj = is_string($raw['obj'] ?? null) ? json_decode($raw['obj'], true) : null;
        $obj = is_array($obj) ? $obj : [];
        $center = is_array($obj['center'] ?? null) ? $obj['center'] : [];
        $draft->view($center['lat'] ?? null, $center['lng'] ?? null, $obj['zoom'] ?? null);
        $draft->height($obj['height'] ?? null);
        $pois = is_array($obj['pois'] ?? null) ? array_values(array_filter($obj['pois'], 'is_array')) : [];
        foreach ($pois as $i => $poi) {
            $this->poi($draft, $i + 1, $poi);
        }
        $title = $raw['title'] ?? '';

        return $draft->finish($id, is_string($title) && trim($title) !== '' ? $title : ($obj['title'] ?? ''));
    }

    /** @param array<string, mixed> $poi */
    private function poi(MapDraft $draft, int $number, array $poi): void
    {
        $text = ['title' => $poi['title'] ?? '', 'description' => $poi['body'] ?? '', 'address' => $poi['address'] ?? ''];
        if (is_array($poi['images'] ?? null) && $poi['images'] !== []) {
            $draft->notice(MigrationNotice::ImageNotMigrated);
        }
        if (is_string($poi['iconid'] ?? null) && trim($poi['iconid']) !== '') {
            $draft->notice(MigrationNotice::IconNotMigrated);
        }
        if (!empty($poi['kml'])) {
            $draft->notice(MigrationNotice::KmlNotMigrated);
        }
        $poly = is_array($poi['poly'] ?? null) ? $poi['poly'] : [];
        $point = is_array($poi['point'] ?? null) ? $poi['point'] : [];
        $type = is_string($poi['type'] ?? null) ? $poi['type'] : '';
        $externalId = 'mappress-poi-' . $number;
        $style = [];
        if (in_array($type, ['polyline', 'polygon', 'circle', 'rectangle'], true)) {
            $filled = $type !== 'polyline';
            $style = $draft->style(
                $poly['strokeColor'] ?? null,
                $filled ? ($poly['fillColor'] ?? null) : null,
                $poly['strokeOpacity'] ?? null,
                $filled ? ($poly['fillOpacity'] ?? null) : null,
                $poly['strokeWeight'] ?? null
            );
        }
        match ($type) {
            'polyline' => $draft->line($externalId, MapDraft::path($poly['path'] ?? null), $text, $style),
            'polygon' => $draft->polygon($externalId, $this->rings($poly['paths'] ?? null), $text, $style),
            'circle' => $draft->circle($externalId, $point['lat'] ?? null, $point['lng'] ?? null, $poly['radius'] ?? null, $text, $style),
            'rectangle' => $this->rectangle($draft, $externalId, $poi['viewport'] ?? null, $text, $style),
            default => $draft->point($externalId, $point['lat'] ?? null, $point['lng'] ?? null, $text),
        };
    }

    /** @return list<list<array{0: float, 1: float}>> */
    private function rings(mixed $paths): array
    {
        if (!is_array($paths)) {
            return [];
        }
        $rings = [];
        foreach ($paths as $path) {
            $rings[] = MapDraft::path($path);
        }

        return $rings;
    }

    /**
     * @param array{title: mixed, description: mixed, address: mixed} $text
     * @param array<string, mixed> $style
     */
    private function rectangle(MapDraft $draft, string $externalId, mixed $viewport, array $text, array $style): void
    {
        $sw = is_array($viewport) && is_array($viewport['sw'] ?? null) ? $viewport['sw'] : [];
        $ne = is_array($viewport) && is_array($viewport['ne'] ?? null) ? $viewport['ne'] : [];
        $draft->rectangle($externalId, $sw['lat'] ?? null, $sw['lng'] ?? null, $ne['lat'] ?? null, $ne['lng'] ?? null, $text, $style);
    }
}
