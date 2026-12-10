<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/** Converts the raw data of one source map; never throws for content problems, they become notices. */
interface ConverterInterface
{
    public function source(): MigrationSource;

    /** @param array<string, mixed> $raw */
    public function convert(int $id, array $raw): ConvertedMap;
}
