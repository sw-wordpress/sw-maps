<?php

declare(strict_types=1);

namespace SWMaps\Tests\Support;

use SWMaps\Core\Contracts\EventsInterface;
use SWMaps\Core\Import\ImportCompleted;

final class RecordingEvents implements EventsInterface
{
    /** @var list<string> */
    public array $log = [];

    public function mapPublished(int $mapId): void
    {
        $this->log[] = 'published:' . $mapId;
    }

    public function layerUpdated(int $layerId, int $mapId): void
    {
        $this->log[] = 'layer:' . $layerId . ':' . $mapId;
    }

    public function importCompleted(ImportCompleted $import): void
    {
        $this->log[] = sprintf(
            'import:%s:%s:%s:%d:%d:%d',
            $import->kind->value,
            implode(',', $import->mapIds),
            implode(',', $import->layerIds),
            $import->created,
            $import->updated,
            $import->skipped
        );
    }
}
