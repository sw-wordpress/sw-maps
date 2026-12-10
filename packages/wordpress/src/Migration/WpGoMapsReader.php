<?php
/**
 * Reads WP Go Maps maps (tables {prefix}wpgmza*). Only reads; maps in its trash (active = 1) are left out.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Migration;

use SWMaps\Core\Migration\MigrationSource;
use SWMaps\Core\Migration\SourceReaderInterface;

final class WpGoMapsReader implements SourceReaderInterface {

	public function __construct( private readonly SourceTables $tables = new SourceTables() ) {
	}

	public function source(): MigrationSource {
		return MigrationSource::WpGoMaps;
	}

	public function available(): bool {
		return $this->tables->exists( 'wpgmza_maps' ) && $this->tables->exists( 'wpgmza' );
	}

	public function ids(): array {
		$rows = $this->tables->rows( 'wpgmza_maps', 'SELECT id FROM %i WHERE active = 0 ORDER BY id LIMIT %d', SourceTables::MAX_ROWS );
		return array_map( static fn ( array $row ): int => (int) $row['id'], $rows );
	}

	/**
	 * Markers, polygons and lines are read with all columns: their columns differ between plugin versions, the
	 * converter uses what is there. Circles and rectangles need the point coordinates (POINT(lat lng)).
	 */
	public function read( int $id ): ?array {
		$maps = $this->tables->rows( 'wpgmza_maps', 'SELECT * FROM %i WHERE id = %d AND active = 0', $id );
		if ( array() === $maps ) {
			return null;
		}
		$map   = $maps[0];
		$limit = SourceTables::MAX_ROWS;
		$named = static fn ( array $rows ): array => array_map( static fn ( array $row ): array => $row + array( 'name' => $row['polyname'] ?? '' ), $rows );
		return array(
			'title'       => $map['map_title'] ?? '',
			'lat'         => $map['map_start_lat'] ?? null,
			'lng'         => $map['map_start_lng'] ?? null,
			'zoom'        => $map['map_start_zoom'] ?? null,
			'height'      => 'px' === ( $map['map_height_type'] ?? '' ) ? ( $map['map_height'] ?? null ) : null,
			'kml'         => $map['kml'] ?? '',
			'unsupported' => $this->count( 'wpgmza_point_labels', $id ) + $this->count( 'wpgmza_image_overlays', $id ),
			'markers'     => $this->tables->rows( 'wpgmza', 'SELECT * FROM %i WHERE map_id = %d ORDER BY id LIMIT %d', $id, $limit ),
			'polygons'    => $named( $this->tables->rows( 'wpgmza_polygon', 'SELECT * FROM %i WHERE map_id = %d ORDER BY id LIMIT %d', $id, $limit ) ),
			'polylines'   => $named( $this->tables->rows( 'wpgmza_polylines', 'SELECT * FROM %i WHERE map_id = %d ORDER BY id LIMIT %d', $id, $limit ) ),
			'circles'     => $this->tables->rows( 'wpgmza_circles', 'SELECT id, name, ST_X(center) AS lat, ST_Y(center) AS lng, radius, color, opacity, lineColor AS linecolor, lineOpacity AS lineopacity, linethickness, description, link FROM %i WHERE map_id = %d ORDER BY id LIMIT %d', $id, $limit ),
			'rectangles'  => $this->tables->rows( 'wpgmza_rectangles', 'SELECT id, name, ST_X(cornerA) AS lat1, ST_Y(cornerA) AS lng1, ST_X(cornerB) AS lat2, ST_Y(cornerB) AS lng2, color, opacity, lineColor AS linecolor, lineOpacity AS lineopacity, linethickness, description, link FROM %i WHERE map_id = %d ORDER BY id LIMIT %d', $id, $limit ),
		);
	}

	private function count( string $suffix, int $map_id ): int {
		$rows = $this->tables->rows( $suffix, 'SELECT COUNT(*) AS n FROM %i WHERE map_id = %d', $map_id );
		return array() === $rows ? 0 : (int) $rows[0]['n'];
	}
}
