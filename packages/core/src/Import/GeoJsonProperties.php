<?php

declare(strict_types=1);

namespace SWMaps\Core\Import;

use SWMaps\Core\Application\Input;
use SWMaps\Core\Exception\ValidationException;

/** Shared property paths for exact comparisons and title placeholders. */
final class GeoJsonProperties
{
    private const PATH = '[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*';
    private const PLACEHOLDER = '/\{(' . self::PATH . ')\}/';

    /** @return array<string, string|int|float|bool|null> */
    public static function filter(mixed $json): array
    {
        if (!is_string($json) || strlen($json) > 8192) {
            throw self::invalidFilter();
        }
        if (trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, false, 4, JSON_BIGINT_AS_STRING);
        if (!$decoded instanceof \stdClass || count(get_object_vars($decoded)) > 20) {
            throw self::invalidFilter();
        }
        $filter = [];
        foreach (get_object_vars($decoded) as $path => $value) {
            if (strlen((string) $path) > 120 || preg_match('/^' . self::PATH . '$/D', (string) $path) !== 1 || ($value !== null && !is_scalar($value))) {
                throw self::invalidFilter();
            }
            $filter[(string) $path] = $value;
        }

        return $filter;
    }

    private static function invalidFilter(): ImportException
    {
        return new ImportException('invalid_property_filter', 'Provide a JSON object with up to 20 property paths and scalar values.');
    }

    /**
     * @param array<mixed> $properties
     * @param array<string, string|int|float|bool|null> $filter
     */
    public static function matches(array $properties, array $filter): bool
    {
        foreach ($filter as $path => $expected) {
            $found = self::lookup($properties, (string) $path);
            if ($found === [] || !self::equals($found[0], $expected)) {
                return false;
            }
        }

        return true;
    }

    private static function equals(mixed $actual, string|int|float|bool|null $expected): bool
    {
        if ((is_int($actual) || is_float($actual)) && (is_int($expected) || is_float($expected))) {
            return $actual == $expected;
        }

        return $actual === $expected;
    }

    public static function validateTemplate(string $template): void
    {
        $rest = preg_replace(self::PLACEHOLDER, '', $template);
        if ($rest === $template || $rest === null || strpbrk($rest, '{}') !== false) {
            throw new ImportException('invalid_layer_template', 'Use property paths inside braces in the layer name.');
        }
    }

    /** @param array<mixed> $properties */
    public static function title(string $template, array $properties): string
    {
        $resolved = preg_replace_callback(self::PLACEHOLDER, static function (array $match) use ($properties): string {
            $value = self::lookup($properties, $match[1])[0] ?? null;
            if (!is_scalar($value) || (is_string($value) && trim($value) === '')) {
                throw new ImportException('layer_title_missing_property', 'A layer name placeholder has no usable property value.');
            }

            return is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }, $template);
        try {
            return Input::string(['layer_title' => $resolved], 'layer_title', true, 200) ?? '';
        } catch (ValidationException) {
            throw new ImportException('invalid_resolved_layer_title', 'The resolved layer name must contain 1 to 200 characters.');
        }
    }

    /**
     * @param array<mixed> $properties
     * @return array{}|array{mixed} An explicit null is distinct from a missing path.
     */
    private static function lookup(array $properties, string $path): array
    {
        $path = str_starts_with($path, 'properties.') ? substr($path, strlen('properties.')) : $path;
        $value = $properties;
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return [];
            }
            $value = $value[$key];
        }

        return [$value];
    }
}
