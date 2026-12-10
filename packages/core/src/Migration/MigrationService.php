<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

use SWMaps\Core\Contracts\MapRepositoryInterface;
use SWMaps\Core\Exception\NotFoundException;
use SWMaps\Core\Exception\ValidationException;
use SWMaps\Core\Export\MapExporter;
use SWMaps\Core\Export\PackageImporter;
use SWMaps\Core\Import\ImportException;
use SWMaps\Core\Import\ImportKind;

/**
 * Migrates maps of other map plugins into new SW Maps draft maps. The source data is converted into the SW Maps
 * package format and written by the PackageImporter, so all selected maps are created in one transaction or not at
 * all. The source plugin's data is only read, never changed.
 */
final class MigrationService
{
    public const MAX_MAPS = MapExporter::PACKAGE_MAX_MAPS;

    /** @var array<string, SourceReaderInterface> */
    private array $readers = [];

    /** @var array<string, ConverterInterface> */
    private array $converters = [];

    /**
     * @param list<SourceReaderInterface> $readers
     * @param list<ConverterInterface> $converters
     */
    public function __construct(
        array $readers,
        array $converters,
        private readonly PackageImporter $importer,
        private readonly MigrationLogInterface $log,
        private readonly MapRepositoryInterface $maps
    ) {
        foreach ($readers as $reader) {
            $this->readers[$reader->source()->value] = $reader;
        }
        foreach ($converters as $converter) {
            $this->converters[$converter->source()->value] = $converter;
        }
    }

    /**
     * Every supported plugin with its maps and what a migration of each map would create, change or leave out.
     *
     * @return list<array{source: string, label: string, available: bool, maps: list<array<string, mixed>>}>
     */
    public function overview(): array
    {
        $out = [];
        foreach (MigrationSource::cases() as $source) {
            $reader = $this->readers[$source->value] ?? null;
            $available = $reader !== null && isset($this->converters[$source->value]) && $reader->available();
            $maps = [];
            if ($available) {
                foreach ($reader->ids() as $id) {
                    $converted = $this->convert($source, $id);
                    if ($converted === null) {
                        continue;
                    }
                    $maps[] = $this->summary($converted) + ['migrated_map_id' => $this->migratedMap($source, $id)];
                }
            }
            $out[] = ['source' => $source->value, 'label' => SourceLabel::of($source), 'available' => $available, 'maps' => $maps];
        }

        return $out;
    }

    /**
     * @param list<int> $ids source map ids
     * @return array{maps: list<array{source_id: int, id: int, title: string, features: int, skipped: int, notices: array<string, int>}>}
     * @throws ValidationException when the selection is empty or too large
     * @throws NotFoundException when a selected map does not exist
     * @throws ImportException when the maps exceed the import limits
     */
    public function migrate(MigrationSource $source, array $ids, int $userId): array
    {
        $ids = array_values(array_unique($ids));
        if ($ids === [] || count($ids) > self::MAX_MAPS) {
            throw ValidationException::field('ids', sprintf('Select between 1 and %d maps.', self::MAX_MAPS));
        }
        $converted = [];
        foreach ($ids as $id) {
            $converted[] = $this->convert($source, $id) ?? throw NotFoundException::for(SourceLabel::of($source) . ' map', $id);
        }
        $package = [
            'format' => MapExporter::PACKAGE_FORMAT,
            'version' => MapExporter::PACKAGE_VERSION,
            'categories' => [],
            'maps' => array_map(static fn (ConvertedMap $map): array => $map->package, $converted),
        ];
        $skipped = array_sum(array_map(static fn (ConvertedMap $map): int => $map->skipped(), $converted));
        $report = $this->importer->import(json_encode($package, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), $userId, ImportKind::Migration, $skipped);
        $out = [];
        foreach ($converted as $i => $map) {
            $created = $report['maps'][$i];
            $this->log->record($source, $map->sourceId, $created['id']);
            $out[] = ['source_id' => $map->sourceId, 'id' => $created['id']] + $this->summary($map);
        }

        return ['maps' => $out];
    }

    private function convert(MigrationSource $source, int $id): ?ConvertedMap
    {
        $reader = $this->readers[$source->value] ?? null;
        $converter = $this->converters[$source->value] ?? null;
        if ($reader === null || $converter === null || !$reader->available()) {
            return null;
        }
        $raw = $reader->read($id);

        return $raw === null ? null : $converter->convert($id, $raw);
    }

    /** @return array{id: int, title: string, features: int, skipped: int, notices: array<string, int>} */
    private function summary(ConvertedMap $map): array
    {
        return ['id' => $map->sourceId, 'title' => $map->title, 'features' => $map->features, 'skipped' => $map->skipped(), 'notices' => $map->notices];
    }

    /** The SW Maps map created by an earlier migration, if it still exists. */
    private function migratedMap(MigrationSource $source, int $id): ?int
    {
        $mapId = $this->log->find($source, $id);

        return $mapId !== null && $this->maps->find($mapId) !== null ? $mapId : null;
    }
}
