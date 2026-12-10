<?php

declare(strict_types=1);

namespace SWMaps\Core\Import;

/** Where imported data came from. */
enum ImportKind: string
{
    /** GeoJSON, GPX or CSV file into one layer. */
    case File = 'file';
    /** SW Maps package file (new draft maps). */
    case Package = 'package';
    /** Maps of another map plugin (new draft maps). */
    case Migration = 'migration';
}
