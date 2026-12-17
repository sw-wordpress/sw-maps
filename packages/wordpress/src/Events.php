<?php
/**
 * Domain events mapped to WordPress actions. Listener failures are logged and never abort the operation.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress;

use SWMaps\Core\Contracts\EventsInterface;
use SWMaps\Core\Import\ImportCompleted;

final class Events implements EventsInterface {

	/**
	 * Version of the hook data contracts (docs/hooks.md). New keys may be added within a version; removing or
	 * changing a key raises it.
	 */
	public const API_VERSION = 1;

	public function mapPublished( int $mapId ): void {
		$this->fire( 'swmap_map_published', $mapId );
	}

	public function layerUpdated( int $layerId, int $mapId ): void {
		$this->fire( 'swmap_layer_updated', $layerId, $mapId );
	}

	public function importCompleted( ImportCompleted $import ): void {
		$this->fire(
			'swmap_import_completed',
			array(
				'version'   => self::API_VERSION,
				'kind'      => $import->kind->value,
				'map_ids'   => $import->mapIds,
				'layer_ids' => $import->layerIds,
				'created'   => $import->created,
				'updated'   => $import->updated,
				'skipped'   => $import->skipped,
				'user_id'   => get_current_user_id(),
			)
		);
	}

	/**
	 * @param non-empty-string         $hook Action name.
	 * @param int|array<string, mixed> ...$args Action arguments.
	 * @no-named-arguments
	 */
	private function fire( string $hook, int|array ...$args ): void {
		try {
			do_action( $hook, ...$args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Callers pass swmap_* hook names only.
		} catch ( \Throwable $e ) {
			error_log( sprintf( 'sw-maps: listener of %s failed: %s', $hook, $e->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
