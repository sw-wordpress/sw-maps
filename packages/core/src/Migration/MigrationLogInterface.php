<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/** Remembers which source map became which SW Maps map, so a second migration is a visible decision. */
interface MigrationLogInterface
{
    public function find(MigrationSource $source, int $sourceId): ?int;

    public function record(MigrationSource $source, int $sourceId, int $mapId): void;
}
