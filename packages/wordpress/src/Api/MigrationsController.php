<?php
/**
 * REST: GET /migrations (supported plugins, their maps and a preview), POST /migrations (create draft maps).
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Api;

use SWMaps\Core\Exception\ValidationException;
use SWMaps\Core\Migration\MigrationSource;
use SWMaps\Core\Migration\MigrationService;
use SWMaps\WordPress\Capabilities;

final class MigrationsController extends BaseController {

	public function register(): void {
		register_rest_route(
			self::NAMESPACE,
			'/migrations',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'overview' ),
					'permission_callback' => $this->can( Capabilities::MANAGE_IMPORTS ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'migrate' ),
					'permission_callback' => $this->can( Capabilities::MANAGE_IMPORTS ),
				),
			)
		);
	}

	public function overview(): \WP_REST_Response|\WP_Error {
		return $this->run( fn () => new \WP_REST_Response( array( 'sources' => $this->services()->migrations()->overview() ) ) );
	}

	public function migrate( \WP_REST_Request $request ): \WP_REST_Response|\WP_Error {
		return $this->run(
			function () use ( $request ) {
				$body   = $this->body( $request );
				$source = MigrationSource::tryFrom( is_string( $body['source'] ?? null ) ? $body['source'] : '' );
				if ( null === $source ) {
					throw ValidationException::field( 'source', 'Unknown source plugin.' );
				}
				$ids = $body['ids'] ?? null;
				if ( ! is_array( $ids ) || count( $ids ) > MigrationService::MAX_MAPS ) {
					throw ValidationException::field( 'ids', 'A list of map ids is required.' );
				}
				$clean = array();
				foreach ( $ids as $id ) {
					if ( ! is_int( $id ) || $id < 1 ) {
						throw ValidationException::field( 'ids', 'Map ids must be positive integers.' );
					}
					$clean[] = $id;
				}
				return new \WP_REST_Response( $this->services()->migrations()->migrate( $source, $clean, get_current_user_id() ), 201 );
			}
		);
	}
}
