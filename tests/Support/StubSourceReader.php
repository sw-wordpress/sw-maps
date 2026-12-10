<?php

declare(strict_types=1);

namespace SWMaps\Tests\Support;

use SWMaps\Core\Migration\MigrationSource;
use SWMaps\Core\Migration\SourceReaderInterface;

/** Source reader over fixed raw maps. */
final class StubSourceReader implements SourceReaderInterface
{
    /** @param array<int, array<string, mixed>> $maps */
    public function __construct(private readonly MigrationSource $source, private readonly array $maps, private readonly bool $available)
    {
    }

    public function source(): MigrationSource
    {
        return $this->source;
    }

    public function available(): bool
    {
        return $this->available;
    }

    public function ids(): array
    {
        return array_keys($this->maps);
    }

    public function read(int $id): ?array
    {
        return $this->maps[$id] ?? null;
    }
}
