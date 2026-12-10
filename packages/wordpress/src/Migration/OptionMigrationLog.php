<?php
/**
 * Migration log in a non-autoloaded option: "source:id" => SW Maps map id.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Migration;

use SWMaps\Core\Migration\MigrationLogInterface;
use SWMaps\Core\Migration\MigrationSource;

final class OptionMigrationLog implements MigrationLogInterface {

	public const OPTION = 'swmap_migrations';

	public function find( MigrationSource $source, int $sourceId ): ?int {
		$log = $this->all();
		$key = $source->value . ':' . $sourceId;
		return isset( $log[ $key ] ) ? $log[ $key ] : null;
	}

	public function record( MigrationSource $source, int $sourceId, int $mapId ): void {
		$log                                     = $this->all();
		$log[ $source->value . ':' . $sourceId ] = $mapId;
		update_option( self::OPTION, $log, false );
	}

	/** @return array<string, int> */
	private function all(): array {
		$stored = get_option( self::OPTION, array() );
		$out    = array();
		foreach ( is_array( $stored ) ? $stored : array() as $key => $value ) {
			if ( is_int( $value ) && $value > 0 ) {
				$out[ (string) $key ] = $value;
			}
		}
		return $out;
	}
}
