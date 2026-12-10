<?php
/**
 * Migration from WP Go Maps and MapPress: source readers, REST routes, permissions and the migration log.
 * The source tables are minimal copies of the plugins' schemas with the columns the readers use.
 *
 * @package sw-maps
 */

use SWMaps\WordPress\Migration\OptionMigrationLog;
use SWMaps\WordPress\Migration\SourceTables;
use SWMaps\WordPress\Migration\WpGoMapsReader;

require_once __DIR__ . '/SwMapsTestCase.php';

final class MigrationTest extends SwMapsTestCase {

	private const TABLES = array( 'wpgmza_maps', 'wpgmza', 'wpgmza_polygon', 'wpgmza_polylines', 'wpgmza_circles', 'wpgmza_rectangles', 'wpgmza_point_labels', 'mapp_maps' );

	public function tear_down(): void {
		global $wpdb;
		foreach ( self::TABLES as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" ); // phpcs:ignore
		}
		delete_option( OptionMigrationLog::OPTION );
		parent::tear_down();
	}

	private function create_sources(): void {
		global $wpdb;
		$p = $wpdb->prefix;
		$queries = array(
			"CREATE TABLE {$p}wpgmza_maps (id int NOT NULL AUTO_INCREMENT, map_title varchar(256) NOT NULL, map_start_lat varchar(700) NOT NULL, map_start_lng varchar(700) NOT NULL, map_start_zoom int NOT NULL, map_height varchar(6) NOT NULL, map_height_type varchar(3) NOT NULL, kml varchar(700) NOT NULL, active int NOT NULL, PRIMARY KEY (id))",
			"CREATE TABLE {$p}wpgmza (id int NOT NULL AUTO_INCREMENT, map_id int NOT NULL, address varchar(700) NOT NULL, description mediumtext NOT NULL, pic varchar(700) NOT NULL, link varchar(2083) NOT NULL, icon varchar(700) NOT NULL, lat varchar(100) NOT NULL, lng varchar(100) NOT NULL, title varchar(700) NOT NULL, category varchar(500) NOT NULL, approved tinyint DEFAULT 1, PRIMARY KEY (id))",
			"CREATE TABLE {$p}wpgmza_polygon (id int NOT NULL AUTO_INCREMENT, map_id int NOT NULL, polydata longtext NOT NULL, description text NOT NULL, innerpolydata longtext NOT NULL, linecolor varchar(7) NOT NULL, lineopacity varchar(7) NOT NULL, fillcolor varchar(7) NOT NULL, opacity varchar(3) NOT NULL, title varchar(250) NOT NULL, link varchar(700) NOT NULL, polyname varchar(100) NOT NULL, linethickness varchar(3) NOT NULL, PRIMARY KEY (id))",
			"CREATE TABLE {$p}wpgmza_polylines (id int NOT NULL AUTO_INCREMENT, map_id int NOT NULL, polydata longtext NOT NULL, linecolor varchar(7) NOT NULL, linethickness varchar(3) NOT NULL, opacity varchar(3) NOT NULL, polyname varchar(100) NOT NULL, title varchar(250) NOT NULL, description text NOT NULL, link varchar(700) NOT NULL, PRIMARY KEY (id))",
			"CREATE TABLE {$p}wpgmza_circles (id int NOT NULL AUTO_INCREMENT, map_id int NOT NULL, name text, center point, radius float, color varchar(16), opacity float, lineColor varchar(16), lineOpacity float DEFAULT 0, description text, linethickness varchar(3) NOT NULL, link varchar(700) NOT NULL, PRIMARY KEY (id))",
			"CREATE TABLE {$p}wpgmza_rectangles (id int NOT NULL AUTO_INCREMENT, map_id int NOT NULL, name text, cornerA point, cornerB point, color varchar(16), opacity float, lineColor varchar(16), lineOpacity float DEFAULT 0, description text, linethickness varchar(3) NOT NULL, link varchar(700) NOT NULL, PRIMARY KEY (id))",
			"CREATE TABLE {$p}wpgmza_point_labels (id int NOT NULL AUTO_INCREMENT, map_id int NOT NULL, PRIMARY KEY (id))",
			"CREATE TABLE {$p}mapp_maps (mapid int NOT NULL AUTO_INCREMENT, otype varchar(32), oid int, status varchar(64), title varchar(512), obj longtext, PRIMARY KEY (mapid))",
			"INSERT INTO {$p}wpgmza_maps VALUES (1, 'Sachsen', '51.0473', '13.0067', 10, '450', 'px', '', 0), (2, 'Papierkorb', '51', '13', 5, '100', '%', '', 1)",
			"INSERT INTO {$p}wpgmza (map_id, address, description, pic, link, icon, lat, lng, title, category, approved) VALUES (1, 'Petersstraße 26, Leipzig', '<p>Markt</p>', '', 'https://example.org', '', '51.338', '12.374', 'Leipzig', '', 1), (1, '', '', '', '', '', '51.05', '13.70', 'Ungeprüft', '', 0)",
			"INSERT INTO {$p}wpgmza_polygon (map_id, polydata, description, innerpolydata, linecolor, lineopacity, fillcolor, opacity, title, link, polyname, linethickness) VALUES (1, '[{\"lat\":51.05,\"lng\":12.69},{\"lat\":51.07,\"lng\":12.90},{\"lat\":50.95,\"lng\":12.81}]', '', '', '#0007cc', '0.75', '#ff0800', '0.5', '', '', 'Dreieck', '6')",
			"INSERT INTO {$p}wpgmza_polylines (map_id, polydata, linecolor, linethickness, opacity, polyname, title, description, link) VALUES (1, '[{\"lat\":51.31,\"lng\":12.50},{\"lat\":51.06,\"lng\":13.61}]', '#808080', '4', '0.5', 'Linie', '', '', '')",
			"INSERT INTO {$p}wpgmza_circles (map_id, name, center, radius, color, opacity, lineColor, lineOpacity, description, linethickness, link) VALUES (1, 'Kreis', ST_GeomFromText('POINT(51 13)'), 2, '#00ff00', 0.3, '#00ff00', 1, '', '2', '')",
			"INSERT INTO {$p}wpgmza_rectangles (map_id, name, cornerA, cornerB, color, opacity, lineColor, lineOpacity, description, linethickness, link) VALUES (1, 'Rechteck', ST_GeomFromText('POINT(51.2 13)'), ST_GeomFromText('POINT(51 13.4)'), '#0000ff', 0.2, '#0000ff', 1, '', '1', '')",
			"INSERT INTO {$p}wpgmza_point_labels (map_id) VALUES (1)",
		);
		foreach ( $queries as $sql ) {
			$this->assertNotFalse( $wpdb->query( $sql ), $sql . ' ' . $wpdb->last_error ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		$obj = wp_json_encode(
			array(
				'center' => array(
					'lat' => 51,
					'lng' => 13,
				),
				'zoom'   => 8,
				'pois'   => array(
					array(
						'title' => '50.729602,12.498826',
						'body'  => '<p>Zwickau</p>',
						'point' => array(
							'lat' => 50.7296,
							'lng' => 12.4988,
						),
					),
				),
			)
		);
		$wpdb->insert( "{$p}mapp_maps", array( 'otype' => 'post', 'oid' => 0, 'status' => '', 'title' => 'Ausflüge', 'obj' => $obj ) );
		$wpdb->insert( "{$p}mapp_maps", array( 'otype' => 'post', 'oid' => 0, 'status' => 'trashed', 'title' => 'Alt', 'obj' => $obj ) );
	}

	/** @return array<string, mixed> */
	private function source( string $key ): array {
		foreach ( $this->rest( 'GET', '/migrations' )->get_data()['sources'] as $source ) {
			if ( $source['source'] === $key ) {
				return $source;
			}
		}
		$this->fail( "Source $key missing." );
	}

	public function test_without_source_tables_nothing_is_available(): void {
		$this->as_role( 'administrator' );
		$response = $this->rest( 'GET', '/migrations' );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			array(
				array(
					'source'    => 'wp-go-maps',
					'label'     => 'WP Go Maps',
					'available' => false,
					'maps'      => array(),
				),
				array(
					'source'    => 'mappress',
					'label'     => 'MapPress',
					'available' => false,
					'maps'      => array(),
				),
			),
			$response->get_data()['sources']
		);
	}

	public function test_overview_lists_maps_outside_the_trash_with_a_preview(): void {
		$this->create_sources();
		$this->as_role( 'administrator' );

		$wpgm = $this->source( 'wp-go-maps' );
		$this->assertTrue( $wpgm['available'] );
		$this->assertCount( 1, $wpgm['maps'] );
		$this->assertSame( 'Sachsen', $wpgm['maps'][0]['title'] );
		$this->assertSame( 5, $wpgm['maps'][0]['features'] );
		$this->assertSame( 1, $wpgm['maps'][0]['skipped'] );
		$this->assertSame(
			array(
				'unsupported_objects' => 1,
				'html_removed'        => 1,
				'unapproved_skipped'  => 1,
				'colors_merged'       => 1,
				'shape_approximated'  => 2,
			),
			$wpgm['maps'][0]['notices']
		);

		$mappress = $this->source( 'mappress' );
		$this->assertSame( array( 'Ausflüge' ), array_column( $mappress['maps'], 'title' ) );
		$this->assertSame( 1, $mappress['maps'][0]['features'] );
	}

	public function test_reader_takes_latitude_first_from_point_columns(): void {
		$this->create_sources();
		$raw = ( new WpGoMapsReader( new SourceTables() ) )->read( 1 );
		$this->assertNotNull( $raw );
		$this->assertEqualsWithDelta( 51.0, (float) $raw['circles'][0]['lat'], 1e-9 );
		$this->assertEqualsWithDelta( 13.0, (float) $raw['circles'][0]['lng'], 1e-9 );
		$this->assertEqualsWithDelta( 51.2, (float) $raw['rectangles'][0]['lat1'], 1e-9 );
		$this->assertSame( '450', $raw['height'] );
		$this->assertNull( ( new WpGoMapsReader( new SourceTables() ) )->read( 2 ), 'maps in the trash are not read' );
	}

	public function test_migrate_creates_draft_maps_and_remembers_them(): void {
		$this->create_sources();
		$user = $this->as_role( 'administrator' );

		$response = $this->rest(
			'POST',
			'/migrations',
			array(
				'source' => 'wp-go-maps',
				'ids'    => array( 1 ),
			)
		);
		$this->assertSame( 201, $response->get_status() );
		$created = $response->get_data()['maps'][0];
		$this->assertSame( 1, $created['source_id'] );
		$this->assertSame( 5, $created['features'] );

		$map = $this->rest( 'GET', "/maps/{$created['id']}" )->get_data();
		$this->assertSame( 'Sachsen', $map['title'] );
		$this->assertSame( 'draft', $map['status'] );
		$this->assertSame( 450, $map['settings']['height'] );
		$this->assertSame( array( 13.0067, 51.0473 ), $map['viewport']['center'] );
		$layers = $this->rest( 'GET', "/maps/{$created['id']}/layers" )->get_data();
		$this->assertCount( 1, $layers );
		$features = $this->rest( 'GET', "/layers/{$layers[0]['id']}/features" )->get_data();
		$this->assertSame(
			array( 'wpgmza-marker-1', 'wpgmza-polygon-1', 'wpgmza-polyline-1', 'wpgmza-circle-1', 'wpgmza-rectangle-1' ),
			array_column( $features, 'external_id' )
		);
		$this->assertSame( 'Markt', $features[0]['properties']['description'] );

		$this->assertSame( $created['id'], $this->source( 'wp-go-maps' )['maps'][0]['migrated_map_id'] );
		$this->assertSame( array( 'wp-go-maps:1' => $created['id'] ), get_option( OptionMigrationLog::OPTION ) );
		$this->assertGreaterThan( 0, $user );

		// The source plugin's data is untouched.
		global $wpdb;
		$this->assertSame( '2', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wpgmza" ) ); // phpcs:ignore
	}

	public function test_a_database_error_aborts_instead_of_dropping_objects(): void {
		global $wpdb;
		$this->create_sources();
		$wpdb->query( "DROP TABLE {$wpdb->prefix}wpgmza_circles" ); // phpcs:ignore
		$wpdb->query( "CREATE TABLE {$wpdb->prefix}wpgmza_circles (id int NOT NULL, map_id int NOT NULL)" ); // phpcs:ignore
		$this->as_role( 'administrator' );
		$suppress = $wpdb->suppress_errors( true );
		$previous = ini_set( 'error_log', '/dev/null' );
		$response = $this->rest(
			'POST',
			'/migrations',
			array(
				'source' => 'wp-go-maps',
				'ids'    => array( 1 ),
			)
		);
		$wpdb->suppress_errors( $suppress );
		ini_set( 'error_log', (string) $previous );
		$this->assertSame( 500, $response->get_status() );
		$this->assertSame( 0, (int) $this->rest( 'GET', '/maps' )->get_headers()['X-WP-Total'] );
	}

	public function test_mappress_map_is_migrated(): void {
		$this->create_sources();
		$this->as_role( 'administrator' );
		$kinds = array();
		add_action(
			'swmap_import_completed',
			static function ( $report ) use ( &$kinds ): void {
				$kinds[] = $report['kind'];
			}
		);
		$response = $this->rest(
			'POST',
			'/migrations',
			array(
				'source' => 'mappress',
				'ids'    => array( 1 ),
			)
		);
		$this->assertSame( 201, $response->get_status() );
		$this->assertSame( 'Ausflüge', $response->get_data()['maps'][0]['title'] );
		$this->assertSame( array( 'migration' ), $kinds );
		remove_all_actions( 'swmap_import_completed' );
	}

	public function test_invalid_requests_are_rejected(): void {
		$this->create_sources();
		$this->as_role( 'administrator' );
		$cases = array(
			array(
				array(
					'source' => 'leaflet',
					'ids'    => array( 1 ),
				),
				400,
			),
			array( array( 'source' => 'mappress' ), 400 ),
			array(
				array(
					'source' => 'mappress',
					'ids'    => array( '1' ),
				),
				400,
			),
			array(
				array(
					'source' => 'mappress',
					'ids'    => array(),
				),
				400,
			),
			array(
				array(
					'source' => 'mappress',
					'ids'    => range( 1, 101 ),
				),
				400,
			),
			array(
				array(
					'source' => 'mappress',
					'ids'    => array( 2 ),
				),
				404,
			),
			array(
				array(
					'source' => 'wp-go-maps',
					'ids'    => array( 2 ),
				),
				404,
			),
		);
		foreach ( $cases as list( $body, $status ) ) {
			$this->assertSame( $status, $this->rest( 'POST', '/migrations', $body )->get_status(), (string) wp_json_encode( $body ) );
		}
		$this->assertSame( 0, (int) $this->rest( 'GET', '/maps' )->get_headers()['X-WP-Total'] );
	}

	public function test_only_import_managers_may_migrate(): void {
		$this->create_sources();
		$body = array(
			'source' => 'mappress',
			'ids'    => array( 1 ),
		);
		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->rest( 'GET', '/migrations' )->get_status() );
		$this->assertSame( 401, $this->rest( 'POST', '/migrations', $body )->get_status() );
		$this->as_role( 'editor' );
		$this->assertSame( 403, $this->rest( 'GET', '/migrations' )->get_status() );
		$this->assertSame( 403, $this->rest( 'POST', '/migrations', $body )->get_status() );
		$this->assertFalse( get_option( OptionMigrationLog::OPTION ) );
	}
}
