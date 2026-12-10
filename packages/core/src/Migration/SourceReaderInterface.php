<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/** Reads the stored maps of another map plugin; the raw data is converted by the matching converter. */
interface SourceReaderInterface
{
    public function source(): MigrationSource;

    /** Whether the plugin's data is present (the plugin itself may be inactive). */
    public function available(): bool;

    /** @return list<int> ids of the maps that can be migrated */
    public function ids(): array;

    /** @return array<string, mixed>|null raw data as the converter expects it, null when the map does not exist */
    public function read(int $id): ?array;
}
