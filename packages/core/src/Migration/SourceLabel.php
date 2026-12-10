<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/** Product names of the source plugins (not translated). */
final class SourceLabel
{
    public static function of(MigrationSource $source): string
    {
        return match ($source) {
            MigrationSource::WpGoMaps => 'WP Go Maps',
            MigrationSource::MapPress => 'MapPress',
        };
    }
}
