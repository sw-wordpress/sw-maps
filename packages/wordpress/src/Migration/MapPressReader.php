<?php
/**
 * Reads MapPress maps (table {prefix}mapp_maps, map data as JSON). Only reads; trashed maps are left out.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Migration;

use SWMaps\Core\Migration\MigrationSource;
use SWMaps\Core\Migration\SourceReaderInterface;

final class MapPressReader implements SourceReaderInterface {

	public function __construct( private readonly SourceTables $tables = new SourceTables() ) {
	}

	public function source(): MigrationSource {
		return MigrationSource::MapPress;
	}

	public function available(): bool {
		return $this->tables->exists( 'mapp_maps' );
	}

	public function ids(): array {
		$rows = $this->tables->rows( 'mapp_maps', "SELECT mapid FROM %i WHERE COALESCE(status, '') <> 'trashed' ORDER BY mapid LIMIT %d", SourceTables::MAX_ROWS );
		return array_map( static fn ( array $row ): int => (int) $row['mapid'], $rows );
	}

	public function read( int $id ): ?array {
		$rows = $this->tables->rows( 'mapp_maps', "SELECT title, obj FROM %i WHERE mapid = %d AND COALESCE(status, '') <> 'trashed'", $id );
		return array() === $rows ? null : $rows[0];
	}
}
