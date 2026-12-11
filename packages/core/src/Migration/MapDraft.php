<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

use SWMaps\Core\Domain\FeatureProperties;
use SWMaps\Core\Domain\Geometry;
use SWMaps\Core\Domain\MapSettings;
use SWMaps\Core\Domain\Viewport;
use SWMaps\Core\Exception\ValidationException;
use SWMaps\Core\Geo\Coordinate;

/**
 * Collects the objects of one source map as SW Maps package features. Every object is checked on its own: an invalid
 * geometry skips that object only, text and links are cleaned, and each change is counted as a notice.
 */
final class MapDraft
{
    private const CIRCLE_SEGMENTS = 64;
    private const METERS_PER_DEGREE = 111320.0;

    /** Both plugins fill empty titles or addresses with the coordinates ("50.729602,12.498826"); they carry no information. */
    private const COORDINATES_ONLY = '/^\s*-?\d{1,3}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$/';

    /** @var list<array<string, mixed>> */
    private array $features = [];

    /** @var array<string, int> */
    private array $notices = [];

    /** @var array<string, mixed> */
    private array $viewport = [];

    /** @var array<string, mixed> */
    private array $settings = [];

    public function __construct(private readonly MigrationSource $source)
    {
    }

    public function notice(MigrationNotice $notice, int $count = 1): void
    {
        if ($count > 0) {
            $this->notices[$notice->value] = ($this->notices[$notice->value] ?? 0) + $count;
        }
    }

    /** Start view; ignored when the centre is not a valid position. */
    public function view(mixed $latitude, mixed $longitude, mixed $zoom): void
    {
        $lat = self::number($latitude);
        $lon = self::number($longitude);
        if ($lat === null || $lon === null) {
            return;
        }
        try {
            $center = new Coordinate($lon, $lat);
        } catch (ValidationException) {
            return;
        }
        $z = self::number($zoom) ?? Viewport::default()->zoom;
        $max = Viewport::default()->maxZoom;
        $this->viewport = [
            'center' => $center->toPosition(),
            'zoom' => (float) max(0, min($max, (int) round($z))),
            'autoBounds' => false,
        ];
    }

    /** Map height in pixels; values outside the SW Maps range are ignored. */
    public function height(mixed $height): void
    {
        $value = self::number(is_string($height) ? preg_replace('/px$/i', '', trim($height)) : $height);
        if ($value !== null && $value >= MapSettings::MIN_HEIGHT && $value <= MapSettings::MAX_HEIGHT) {
            $this->settings['height'] = (int) round($value);
        }
    }

    /**
     * @param array{title?: mixed, description?: mixed, address?: mixed, link?: mixed} $text
     * @param array<string, mixed> $style
     */
    public function point(string $externalId, mixed $latitude, mixed $longitude, array $text, array $style = []): void
    {
        $lat = self::number($latitude);
        $lon = self::number($longitude);
        if ($lat === null || $lon === null) {
            $this->notice(MigrationNotice::InvalidGeometry);

            return;
        }
        $this->add($externalId, ['type' => 'Point', 'coordinates' => [$lon, $lat]], $text, $style);
    }

    /**
     * @param list<array{0: float, 1: float}> $path positions as [longitude, latitude]
     * @param array{title?: mixed, description?: mixed, address?: mixed, link?: mixed} $text
     * @param array<string, mixed> $style
     */
    public function line(string $externalId, array $path, array $text, array $style = []): void
    {
        $this->add($externalId, ['type' => 'LineString', 'coordinates' => $path], $text, $style);
    }

    /**
     * @param list<list<array{0: float, 1: float}>> $rings outer ring first; rings are closed here
     * @param array{title?: mixed, description?: mixed, address?: mixed, link?: mixed} $text
     * @param array<string, mixed> $style
     */
    public function polygon(string $externalId, array $rings, array $text, array $style = []): void
    {
        $closed = [];
        foreach ($rings as $ring) {
            if ($ring !== [] && $ring[0] !== $ring[count($ring) - 1]) {
                $ring[] = $ring[0];
            }
            $closed[] = $ring;
        }
        $this->add($externalId, ['type' => 'Polygon', 'coordinates' => $closed], $text, $style);
    }

    /**
     * A circle becomes a polygon with 64 corners.
     *
     * @param array{title?: mixed, description?: mixed, address?: mixed, link?: mixed} $text
     * @param array<string, mixed> $style
     */
    public function circle(string $externalId, mixed $latitude, mixed $longitude, mixed $radiusMeters, array $text, array $style = []): void
    {
        $lat = self::number($latitude);
        $lon = self::number($longitude);
        $radius = self::number($radiusMeters);
        if ($lat === null || $lon === null || $radius === null || $radius <= 0 || abs($lat) >= 90) {
            $this->notice(MigrationNotice::InvalidGeometry);

            return;
        }
        $dLat = $radius / self::METERS_PER_DEGREE;
        $dLon = $radius / (self::METERS_PER_DEGREE * cos(deg2rad($lat)));
        if ($dLon >= 180) {
            $this->notice(MigrationNotice::InvalidGeometry);

            return;
        }
        // Rounded down to the stored precision, so rounding cannot push the boundary out of range.
        $limit = floor(Coordinate::MAX_LATITUDE * 1e7) / 1e7;
        $ring = [];
        for ($i = 0; $i < self::CIRCLE_SEGMENTS; ++$i) {
            $angle = 2 * M_PI * $i / self::CIRCLE_SEGMENTS;
            $y = max(-$limit, min($limit, $lat + $dLat * sin($angle)));
            $ring[] = [$lon + $dLon * cos($angle), $y];
        }
        $this->notice(MigrationNotice::ShapeApproximated);
        $this->ring($externalId, $ring, $text, $style);
    }

    /**
     * Splits a ring whose longitudes leave [-180, 180] into the parts on either side of the antimeridian
     * (shifted back into range); rings within range are returned unchanged. Rings come back closed and rounded.
     *
     * @param non-empty-list<array{0: float, 1: float}> $ring open ring, width below 360 degrees
     * @return list<list<array{0: float, 1: float}>>
     */
    private static function splitAtAntimeridian(array $ring): array
    {
        $lons = array_column($ring, 0);
        if (min($lons) < -180) {
            $ring = array_map(static fn (array $p): array => [$p[0] + 360, $p[1]], $ring);
        } elseif (max($lons) <= 180) {
            return [self::closeRound($ring)];
        }
        $west = self::clip($ring, static fn (float $x): bool => $x <= 180);
        $east = array_map(
            static fn (array $p): array => [$p[0] - 360, $p[1]],
            self::clip($ring, static fn (float $x): bool => $x >= 180)
        );

        return [self::closeRound($west), self::closeRound($east)];
    }

    /**
     * Sutherland-Hodgman clipping of a ring against the half-plane given by $inside, with the edge at longitude 180.
     *
     * @param list<array{0: float, 1: float}> $ring
     * @param callable(float): bool $inside
     * @return list<array{0: float, 1: float}>
     */
    private static function clip(array $ring, callable $inside): array
    {
        $out = [];
        $count = count($ring);
        for ($i = 0; $i < $count; ++$i) {
            $current = $ring[$i];
            $previous = $ring[($i + $count - 1) % $count];
            $currentIn = $inside($current[0]);
            if ($currentIn !== $inside($previous[0])) {
                $t = (180 - $previous[0]) / ($current[0] - $previous[0]);
                $out[] = [180.0, $previous[1] + $t * ($current[1] - $previous[1])];
            }
            if ($currentIn) {
                $out[] = $current;
            }
        }

        return $out;
    }

    /**
     * @param list<array{0: float, 1: float}> $ring
     * @return list<array{0: float, 1: float}>
     */
    private static function closeRound(array $ring): array
    {
        $ring = array_map(static fn (array $p): array => [round($p[0], 7), round($p[1], 7)], $ring);
        $ring[] = $ring[0];

        return $ring;
    }

    /**
     * A west longitude greater than the east one means the rectangle crosses the antimeridian; it is then split.
     *
     * @param array{title?: mixed, description?: mixed, address?: mixed, link?: mixed} $text
     * @param array<string, mixed> $style
     */
    public function rectangle(string $externalId, mixed $south, mixed $west, mixed $north, mixed $east, array $text, array $style = []): void
    {
        $values = [self::number($south), self::number($west), self::number($north), self::number($east)];
        if (in_array(null, $values, true)) {
            $this->notice(MigrationNotice::InvalidGeometry);

            return;
        }
        [$s, $w, $n, $e] = [min($values[0], $values[2]), $values[1], max($values[0], $values[2]), $values[3]];
        if ($w > $e) {
            $e += 360;
        }
        $this->notice(MigrationNotice::ShapeApproximated);
        $this->ring($externalId, [[$w, $s], [$e, $s], [$e, $n], [$w, $n]], $text, $style);
    }

    /**
     * Adds an open ring as polygon, split into a two-part multipolygon when it crosses the antimeridian.
     *
     * @param non-empty-list<array{0: float, 1: float}> $ring
     * @param array{title?: mixed, description?: mixed, address?: mixed, link?: mixed} $text
     * @param array<string, mixed> $style
     */
    private function ring(string $externalId, array $ring, array $text, array $style): void
    {
        $parts = self::splitAtAntimeridian($ring);
        if (count($parts) === 1) {
            $this->polygon($externalId, [$parts[0]], $text, $style);

            return;
        }
        $this->add($externalId, ['type' => 'MultiPolygon', 'coordinates' => [[$parts[0]], [$parts[1]]]], $text, $style);
    }

    public function finish(int $sourceId, mixed $title): ConvertedMap
    {
        $name = self::text($title, FeatureProperties::MAX_TITLE, false);
        if ($name === '') {
            $name = sprintf('%s #%d', SourceLabel::of($this->source), $sourceId);
        }
        $package = [
            'title' => $name,
            'description' => '',
            'slug' => '',
            'viewport' => $this->viewport,
            'settings' => $this->settings,
            'layers' => [[
                'title' => $name,
                'status' => 'published',
                'style' => [],
                'sort_order' => 0,
                'visible' => true,
                'features' => $this->features,
            ]],
        ];

        return new ConvertedMap($sourceId, $name, $package, count($this->features), $this->notices);
    }

    /**
     * Parses a list of positions given as {lat, lng} objects (JSON) or as "(lat, lng),(lat, lng)" text.
     *
     * @return list<array{0: float, 1: float}> positions as [longitude, latitude]
     */
    public static function path(mixed $input): array
    {
        if (is_string($input)) {
            $trimmed = trim($input);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return self::path($decoded);
            }
            preg_match_all('/\(\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*\)/', $trimmed, $m, PREG_SET_ORDER);

            return array_map(static fn (array $p): array => [(float) $p[2], (float) $p[1]], $m);
        }
        if (!is_array($input)) {
            return [];
        }
        $out = [];
        foreach ($input as $point) {
            $lat = is_array($point) ? self::number($point['lat'] ?? null) : null;
            $lon = is_array($point) ? self::number($point['lng'] ?? null) : null;
            if ($lat === null || $lon === null) {
                return [];
            }
            $out[] = [$lon, $lat];
        }

        return $out;
    }

    /** `#rgb` or `#rrggbb` as lower case `#rrggbb`, otherwise null. */
    public static function color(mixed $value): ?string
    {
        if (!is_string($value) || preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($value), $m) !== 1) {
            return null;
        }
        $hex = strtolower($m[1]);
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return '#' . $hex;
    }

    /**
     * Line and fill values as SW Maps style: `color` is the line (outline) colour, `fillColor` is only set when it
     * differs (without it an area is filled with its outline colour).
     *
     * @return array<string, scalar>
     */
    public function style(mixed $lineColor, mixed $fillColor, mixed $lineOpacity, mixed $fillOpacity, mixed $weight): array
    {
        $fill = self::color($fillColor);
        $color = self::color($lineColor) ?? $fill;
        $style = [];
        if ($color !== null) {
            $style['color'] = $color;
        }
        if ($fill !== null && $fill !== $color) {
            $style['fillColor'] = $fill;
        }
        foreach (['opacity' => $lineOpacity, 'fillOpacity' => $fillOpacity] as $key => $value) {
            $number = self::number($value);
            if ($number !== null && $number >= 0 && $number <= 1) {
                $style[$key] = round($number, 2);
            }
        }
        $width = self::number($weight);
        if ($width !== null && $width > 0) {
            $style['weight'] = (int) max(1, min(20, round($width)));
        }

        return $style;
    }

    public static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $number = (float) $value;
        } elseif (is_string($value) && is_numeric(trim($value))) {
            $number = (float) trim($value);
        } else {
            return null;
        }

        return is_finite($number) ? $number : null;
    }

    /**
     * @param array{title?: mixed, description?: mixed, address?: mixed, link?: mixed} $text
     * @param array<string, mixed> $geometry
     * @param array<string, mixed> $style
     */
    private function add(string $externalId, array $geometry, array $text, array $style): void
    {
        try {
            $valid = Geometry::fromArray($geometry);
        } catch (ValidationException) { // also covers InvalidGeometryException
            $this->notice(MigrationNotice::InvalidGeometry);

            return;
        }
        $description = $text['description'] ?? '';
        if (is_string($description) && $description !== strip_tags($description)) {
            $this->notice(MigrationNotice::HtmlRemoved);
        }
        $properties = [
            'title' => $this->field(self::informative($text['title'] ?? ''), FeatureProperties::MAX_TITLE, false),
            'description' => $this->field(is_string($description) ? self::blockText($description) : '', FeatureProperties::MAX_DESCRIPTION, true),
            'address' => $this->field(self::informative($text['address'] ?? ''), FeatureProperties::MAX_ADDRESS, false),
        ];
        $link = is_string($text['link'] ?? null) ? trim($text['link']) : '';
        if ($link !== '') {
            $safe = FeatureProperties::safeUrl($link);
            if ($safe === null) {
                $this->notice(MigrationNotice::LinkDropped);
            } else {
                $properties['link'] = $safe;
            }
        }
        $this->features[] = [
            'external_id' => $externalId,
            'geometry' => $valid->toArray(),
            'properties' => $properties,
            'style' => $style,
            'categories' => [],
        ];
    }

    private static function informative(mixed $value): mixed
    {
        return is_string($value) && preg_match(self::COORDINATES_ONLY, $value) === 1 ? '' : $value;
    }

    private function field(mixed $value, int $max, bool $multiline): string
    {
        $clean = self::text($value, PHP_INT_MAX, $multiline);
        if (mb_strlen($clean) > $max) {
            $this->notice(MigrationNotice::TextShortened);
            $clean = rtrim(mb_substr($clean, 0, $max - 1)) . '…';
        }

        return $clean;
    }

    private static function text(mixed $value, int $max, bool $multiline): string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return '';
        }
        $clean = FeatureProperties::plain(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $multiline);

        return mb_substr($clean, 0, $max);
    }

    /** Keeps paragraph and line breaks of HTML descriptions as new lines before the tags are removed. */
    private static function blockText(string $html): string
    {
        $text = (string) preg_replace('#<br\s*/?>#i', "\n", $html);

        return (string) preg_replace('#</(p|div|li|h[1-6])>#i', "\n", $text);
    }
}
