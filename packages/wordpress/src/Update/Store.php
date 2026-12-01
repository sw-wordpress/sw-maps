<?php
/**
 * Non-autoloaded, network-wide state and compare-and-delete locks.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Update;

final class Store {

	public const STATE = 'swmap_verified_github_updates_v1';
	public const LOCK  = 'swmap_verified_github_updates_lock_v1';

	/**
	 * Persistent state (survives transient and object-cache flushes).
	 *
	 * @return array<string,mixed>
	 */
	public static function read(): array {
		$value = get_site_option( self::STATE, array() );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * @param array<string,mixed> $state New state.
	 */
	public static function write( array $state ): bool {
		if ( is_multisite() ) {
			return update_site_option( self::STATE, $state ) || self::read() === $state;
		}
		return update_option( self::STATE, $state, false ) || self::read() === $state;
	}

	/**
	 * Name of the database-wide mutex that makes lease acquisition atomic (GET_LOCK names are server wide).
	 */
	public static function guard_name(): string {
		global $wpdb;
		return 'swmap_upd_' . substr( hash( 'sha256', DB_NAME . ':' . $wpdb->base_prefix . ':' . get_current_network_id() . ':' . self::LOCK ), 0, 32 );
	}

	/**
	 * Drops cached copies so lease decisions always use the database row, not a request-local object cache.
	 */
	private static function flush_cache( string $name ): void {
		if ( is_multisite() ) {
			wp_cache_delete( get_current_network_id() . ':' . $name, 'site-options' );
			wp_cache_delete( get_current_network_id() . ':notoptions', 'site-options' );
		} else {
			wp_cache_delete( $name, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			wp_cache_delete( 'alloptions', 'options' );
		}
	}

	/**
	 * Takes the lease unless another unexpired owner holds it.
	 *
	 * WordPress options have no unique key (sitemeta not at all) and add_site_option() reads before it inserts, so
	 * check-then-insert is serialised with a short MySQL/MariaDB named lock.
	 *
	 * @return array{token:string,expires:int}|false
	 */
	public static function acquire(): array|false {
		if ( ! self::lock_mutex() ) {
			return false;
		}
		try {
			self::flush_cache( self::LOCK );
			self::flush_cache( self::STATE );
			$previous = get_site_option( self::LOCK, false );
			if ( is_array( $previous ) && ( $previous['expires'] ?? PHP_INT_MAX ) <= time() ) {
				self::release( $previous );
			}
			$lock  = array(
				'token'   => wp_generate_password( 32, false ),
				'expires' => time() + 120,
			);
			$added = is_multisite() ? add_site_option( self::LOCK, $lock ) : add_option( self::LOCK, $lock, '', false );
			return $added ? $lock : false;
		} finally {
			self::unlock_mutex();
		}
	}

	private static function lock_mutex(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Named database locks have no WordPress API.
		return 1 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 2 )', self::guard_name() ) );
	}

	private static function unlock_mutex(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Named database locks have no WordPress API.
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', self::guard_name() ) );
	}

	/**
	 * Publishes state while lease takeover is excluded by the database mutex.
	 *
	 * @param array{token:string,expires:int} $lock The lease acquired by this request.
	 * @param array<string,mixed>             $state State to publish.
	 */
	public static function commit( array $lock, array $state ): bool {
		if ( ! self::lock_mutex() ) {
			return false;
		}
		try {
			return self::owns( $lock ) && self::write( $state );
		} finally {
			self::unlock_mutex();
		}
	}

	/**
	 * Whether this request still owns an unexpired lease (read fresh from the database).
	 *
	 * @param array<string,mixed> $lock Exact lease acquired by this request.
	 */
	public static function owns( array $lock ): bool {
		self::flush_cache( self::LOCK );
		return get_site_option( self::LOCK, false ) === $lock && time() < (int) $lock['expires'];
	}

	/**
	 * Atomic ownership check: an expired request must never delete its successor's lock.
	 * Uses conditional WordPress option SQL because the option API has no compare-and-delete.
	 *
	 * @param array<string,mixed> $lock Exact value originally acquired.
	 */
	public static function release( array $lock ): void {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Atomic platform lock; values are prepared, table identifiers are WordPress-owned.
		if ( is_multisite() ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE site_id = %d AND meta_key = %s AND BINARY meta_value = %s", get_current_network_id(), self::LOCK, maybe_serialize( $lock ) ) );
			wp_cache_delete( get_current_network_id() . ':' . self::LOCK, 'site-options' );
		} else {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND BINARY option_value = %s", self::LOCK, maybe_serialize( $lock ) ) );
			wp_cache_delete( self::LOCK, 'options' );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
