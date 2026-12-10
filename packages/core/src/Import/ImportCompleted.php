<?php

declare(strict_types=1);

namespace SWMaps\Core\Import;

/** A finished, committed import: what was written where. */
final class ImportCompleted
{
    /**
     * @param list<int> $mapIds maps that received data (new or existing)
     * @param list<int> $layerIds layers that received data
     */
    public function __construct(
        public readonly ImportKind $kind,
        public readonly array $mapIds,
        public readonly array $layerIds,
        public readonly int $created,
        public readonly int $updated,
        public readonly int $skipped
    ) {
    }
}
