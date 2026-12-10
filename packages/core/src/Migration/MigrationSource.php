<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/** Map plugins whose data can be migrated into SW Maps. */
enum MigrationSource: string
{
    case WpGoMaps = 'wp-go-maps';
    case MapPress = 'mappress';
}
