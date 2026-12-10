<?php

declare(strict_types=1);

namespace SWMaps\Core\Migration;

/**
 * What a migration changed or left out. The report counts each notice per map, so the user can decide what to rework
 * after the migration.
 */
enum MigrationNotice: string
{
    /** An object without a valid geometry was skipped. */
    case InvalidGeometry = 'invalid_geometry';
    /** A marker that was never approved in the source plugin was skipped. */
    case UnapprovedSkipped = 'unapproved_skipped';
    /** Formatting (HTML) was removed from a description; the text is kept. */
    case HtmlRemoved = 'html_removed';
    /** A text was longer than SW Maps allows and was shortened. */
    case TextShortened = 'text_shortened';
    /** A link was not an http(s), mailto or tel link and was left out. */
    case LinkDropped = 'link_dropped';
    /** A custom marker icon was replaced by the default pin. */
    case IconNotMigrated = 'icon_not_migrated';
    /** An image of a marker was not migrated. */
    case ImageNotMigrated = 'image_not_migrated';
    /** Category assignments were not migrated. */
    case CategoriesNotMigrated = 'categories_not_migrated';
    /** A circle or rectangle became a polygon. */
    case ShapeApproximated = 'shape_approximated';
    /** Different line and fill colours were merged into one colour. */
    case ColorsMerged = 'colors_merged';
    /** A KML file linked to the map was not migrated. */
    case KmlNotMigrated = 'kml_not_migrated';
    /** Objects SW Maps has no counterpart for (labels, image overlays, heatmaps) were left out. */
    case UnsupportedObjects = 'unsupported_objects';
}
