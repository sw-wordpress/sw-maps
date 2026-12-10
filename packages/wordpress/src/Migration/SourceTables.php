<?php
/**
 * Read-only access to the tables of other map plugins.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Migration;

final class SourceTables {

	/** Upper bound of rows read per object type and map; the import limits reject larger maps anyway. */
	public const MAX_ROWS = 100000;

	/** @var array<string, bool> */
	private array $exists = array();

	public function name( string $suffix ): string {
		global $wpdb;
		return $wpdb->prefix . $suffix;
	}

	/** Checks a table by selecting from it (SHOW TABLES does not list temporary tables). */
	public function exists( string $suffix ): bool {
		global $wpdb;
		$table = $this->name( $suffix );
		if ( ! isset( $this->exists[ $table ] ) ) {
			$suppress               = $wpdb->suppress_errors( true );
			$result                 = $wpdb->query( $wpdb->prepare( 'SELECT 1 FROM %i LIMIT 0', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$this->exists[ $table ] = false !== $result;
			$wpdb->suppress_errors( $suppress );
		}
		return $this->exists[ $table ];
	}

	/**
	 * Runs a prepared SELECT; the first placeholder of $sql must be %i for the table. A database error aborts the
	 * migration instead of silently returning fewer objects.
	 *
	 * @param string     $suffix  Table name without prefix.
	 * @param string     $sql     Constant query with placeholders.
	 * @param int|string ...$args Further placeholder values.
	 * @return list<array<string, mixed>>
	 * @throws \RuntimeException When the query fails.
	 */
	public function rows( string $suffix, string $sql, int|string ...$args ): array {
		global $wpdb;
		if ( ! $this->exists( $suffix ) ) {
			return array();
		}
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $this->name( $suffix ), ...$args ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- $sql is a constant of the readers; values are placeholders.
		if ( ! is_array( $rows ) || '' !== $wpdb->last_error ) {
			throw new \RuntimeException( sprintf( 'Reading %s failed: %s', esc_html( $this->name( $suffix ) ), esc_html( $wpdb->last_error ) ) );
		}
		return array_values( $rows );
	}
}
