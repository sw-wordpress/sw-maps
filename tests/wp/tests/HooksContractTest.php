<?php
/**
 * Contract tests of the public hook API (docs/hooks.md): every documented hook exists and every hook in the code is
 * documented; action payloads have the documented types and keys and are dispatched after the commit.
 *
 * @package sw-maps
 */

use SWMaps\WordPress\Events;
use SWMaps\WordPress\Persistence\Schema;

require_once __DIR__ . '/SwMapsTestCase.php';

final class HooksContractTest extends SwMapsTestCase {

	private const IMPORT_KEYS = array( 'version', 'kind', 'map_ids', 'layer_ids', 'created', 'updated', 'skipped', 'user_id' );

	public function tear_down(): void {
		remove_all_actions( 'swmap_import_completed' );
		remove_all_actions( 'swmap_layer_updated' );
		remove_all_filters( 'swmap_render_options' );
		parent::tear_down();
	}

	/** @return list<string> */
	private static function documented(): array {
		$docs = (string) file_get_contents( dirname( __DIR__, 3 ) . '/docs/hooks.md' );
		preg_match_all( '/^\| `(swmap_[a-z_]+)` \| (?:action|filter) \|/m', $docs, $m );
		$hooks = $m[1];
		sort( $hooks );
		return $hooks;
	}

	/** @return list<string> */
	private static function used(): array {
		$hooks = array();
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/packages/wordpress/src' ) );
		foreach ( $files as $file ) {
			if ( ! $file->isFile() || 'php' !== $file->getExtension() || str_contains( $file->getPathname(), '/Update/' ) ) {
				continue;
			}
			preg_match_all( '/(?:apply_filters|do_action|->fire)\(\s*\'(swmap_[a-z_]+)\'/', (string) file_get_contents( $file->getPathname() ), $m );
			$hooks = array_merge( $hooks, $m[1] );
		}
		$hooks = array_values( array_unique( $hooks ) );
		sort( $hooks );
		return $hooks;
	}

	public function test_documented_hooks_and_hooks_in_the_code_match(): void {
		$this->assertNotEmpty( self::documented() );
		$this->assertSame( self::documented(), self::used() );
	}

	public function test_the_documented_api_version_matches_the_code(): void {
		$docs = (string) file_get_contents( dirname( __DIR__, 3 ) . '/docs/hooks.md' );
		$this->assertMatchesRegularExpression( '/Hook-API-Version: ' . Events::API_VERSION . '\b/', $docs );
	}

	public function test_file_import_reports_after_the_commit(): void {
		$map_id = $this->create_map();
		$user   = get_current_user_id();
		$calls  = array();
		add_action(
			'swmap_import_completed',
			static function ( $report ) use ( &$calls ): void {
				global $wpdb;
				$report['_features_in_db'] = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Schema::table( 'features' ) ); // phpcs:ignore WordPress.DB
				$calls[]                   = $report;
			}
		);
		$content = (string) wp_json_encode(
			array(
				'type'     => 'FeatureCollection',
				'features' => array(
					array(
						'type'       => 'Feature',
						'geometry'   => array(
							'type'        => 'Point',
							'coordinates' => array( 8.4, 49.0 ),
						),
						'properties' => array( 'name' => 'A' ),
					),
					array(
						'type'       => 'Feature',
						'geometry'   => null,
						'properties' => array( 'name' => 'kaputt' ),
					),
				),
			)
		);
		$body    = array(
			'map_id'       => $map_id,
			'format'       => 'geojson',
			'content'      => $content,
			'skip_invalid' => true,
		);
		$this->rest( 'POST', '/imports', $body + array( 'dry_run' => true ) );
		$this->assertSame( array(), $calls, 'a preview is no import' );

		$response = $this->rest( 'POST', '/imports', $body );
		$this->assertSame( 200, $response->get_status() );
		$this->assertCount( 1, $calls );
		$report = $calls[0];
		$this->assertSame( array_merge( self::IMPORT_KEYS, array( '_features_in_db' ) ), array_keys( $report ) );
		$this->assertSame( Events::API_VERSION, $report['version'] );
		$this->assertSame( 'file', $report['kind'] );
		$this->assertSame( array( $map_id ), $report['map_ids'] );
		$this->assertSame( array( $response->get_data()['layer_id'] ), $report['layer_ids'] );
		$this->assertSame( array( 1, 0, 1 ), array( $report['created'], $report['updated'], $report['skipped'] ) );
		$this->assertSame( $user, $report['user_id'] );
		$this->assertSame( 1, $report['_features_in_db'] );
	}

	public function test_package_import_reports_the_new_maps(): void {
		$map_id = $this->create_map( 'Quelle' );
		$layer  = $this->rest( 'POST', "/maps/{$map_id}/layers", array( 'title' => 'L' ) )->get_data();
		$this->rest(
			'POST',
			"/layers/{$layer['id']}/features",
			array(
				'geometry' => array(
					'type'        => 'Point',
					'coordinates' => array( 8.4, 49.0 ),
				),
			)
		);
		$package = $this->rest( 'GET', "/maps/{$map_id}/export", null, array( 'format' => 'json' ) )->get_data()['content'];
		$calls   = array();
		add_action(
			'swmap_import_completed',
			static function ( $report ) use ( &$calls ): void {
				$calls[] = $report;
			}
		);
		$created = $this->rest( 'POST', '/imports/package', array( 'content' => $package ) )->get_data();
		$this->assertCount( 1, $calls );
		$this->assertSame( 'package', $calls[0]['kind'] );
		$this->assertSame( array( $created['maps'][0]['id'] ), $calls[0]['map_ids'] );
		$this->assertCount( 1, $calls[0]['layer_ids'] );
		$this->assertSame( 1, $calls[0]['created'] );
	}

	public function test_layer_updated_receives_layer_and_map_ids(): void {
		$map_id = $this->create_map();
		$calls  = array();
		add_action(
			'swmap_layer_updated',
			static function ( ...$args ) use ( &$calls ): void {
				$calls[] = $args;
			},
			10,
			2
		);
		$layer = $this->rest( 'POST', "/maps/{$map_id}/layers", array( 'title' => 'L' ) )->get_data();
		$this->assertSame( array( array( $layer['id'], $map_id ) ), $calls );
	}

	public function test_a_failing_import_listener_does_not_undo_the_import(): void {
		$map_id = $this->create_map();
		add_action(
			'swmap_import_completed',
			static function (): void {
				throw new \RuntimeException( 'listener failed' );
			}
		);
		$previous = ini_set( 'error_log', '/dev/null' );
		$response = $this->rest(
			'POST',
			'/imports',
			array(
				'map_id'  => $map_id,
				'format'  => 'csv',
				'content' => "name,lat,lon\nA,49,8.4\n",
			)
		);
		ini_set( 'error_log', (string) $previous );
		$this->assertSame( 200, $response->get_status() );
		$this->assertTrue( $response->get_data()['imported'] );
	}

	public function test_render_options_filter_receives_options_and_map_id(): void {
		$map_id = $this->create_map();
		$this->rest( 'PATCH', "/maps/{$map_id}", array( 'status' => 'published' ) );
		$seen = array();
		add_filter(
			'swmap_render_options',
			static function ( $options, $id ) use ( &$seen ) {
				$seen = array( is_array( $options ), $id );
				return $options;
			},
			10,
			2
		);
		swmap_render_map( $map_id );
		$this->assertSame( array( true, $map_id ), $seen );
	}
}
