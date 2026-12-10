<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/** One source map converted to a SW Maps package entry, with what the conversion changed or left out. */
final class ConvertedMap
{
    /**
     * @param array<string, mixed> $package map entry of the SW Maps package format (see MapExporter)
     * @param array<string, int> $notices count per MigrationNotice value
     */
    public function __construct(
        public readonly int $sourceId,
        public readonly string $title,
        public readonly array $package,
        public readonly int $features,
        public readonly array $notices
    ) {
    }

    /** Objects that were not migrated at all. */
    public function skipped(): int
    {
        return ($this->notices[MigrationNotice::InvalidGeometry->value] ?? 0)
            + ($this->notices[MigrationNotice::UnapprovedSkipped->value] ?? 0);
    }
}
