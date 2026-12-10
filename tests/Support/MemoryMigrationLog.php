<?php

declare(strict_types=1);

namespace SWMaps\Tests\Support;

use SWMaps\Core\Migration\MigrationLogInterface;
use SWMaps\Core\Migration\MigrationSource;

/** Migration log in memory. */
final class MemoryMigrationLog implements MigrationLogInterface
{
    /** @var array<string, int> */
    private array $log = [];

    public function find(MigrationSource $source, int $sourceId): ?int
    {
        return $this->log[$source->value . ':' . $sourceId] ?? null;
    }

    public function record(MigrationSource $source, int $sourceId, int $mapId): void
    {
        $this->log[$source->value . ':' . $sourceId] = $mapId;
    }
}
