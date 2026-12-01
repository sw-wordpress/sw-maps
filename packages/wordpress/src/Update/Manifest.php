<?php
/**
 * Signed, repository-bound release metadata. No WordPress state or HTTP.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Update;

use RuntimeException;
use stdClass;
use Throwable;
use WP_Error;

final class Manifest {

	public const MAX_BYTES = 262144;

	public static function valid_version( string $version ): bool {
		return 1 === preg_match( '/^(?:0|[1-9][0-9]{0,8})(?:\.(?:0|[1-9][0-9]{0,8})){2}$/D', $version );
	}

	public static function valid_key_id( string $id ): bool {
		return 1 === preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $id );
	}

	/** @param array<mixed> $release GitHub release response. */
	public static function stable_release( array $release ): bool {
		return is_int( $release['id'] ?? null ) && $release['id'] > 0
			&& is_string( $release['tag_name'] ?? null ) && self::valid_version( $release['tag_name'] )
			&& false === ( $release['draft'] ?? null ) && false === ( $release['prerelease'] ?? null );
	}

	/**
	 * Locally fixed release identity.
	 *
	 * @return array{repository:string,repository_id:int,main_slug:string,allowed_slugs:list<string>}
	 */
	public static function source(): array {
		/** @var array{repository:string,repository_id:int,main_slug:string,allowed_slugs:list<string>} $source */
		$source = require __DIR__ . '/Config/source.php';
		return $source;
	}

	/**
	 * Verifies signature, identity and schema.
	 *
	 * @param string               $raw      Exact signed bytes.
	 * @param string               $envelope Signature metadata (JSON).
	 * @param array<string,string> $keys     Trusted public keys by key ID.
	 * @param array<string,mixed>  $release  GitHub release object the manifest must be bound to.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function verify( string $raw, string $envelope, array $keys, array $release ): array|WP_Error {
		try {
			return self::verify_or_throw( $raw, $envelope, $keys, $release );
		} catch ( Throwable $error ) {
			return new WP_Error(
				'untrusted_release',
				__( 'Release verification failed. The release was not accepted.', 'sw-maps' ),
				array( 'reason' => $error->getMessage() )
			);
		}
	}

	/**
	 * Throwing implementation of verify().
	 *
	 * @param string               $raw      Exact signed bytes.
	 * @param string               $envelope Signature metadata (JSON).
	 * @param array<string,string> $keys     Trusted public keys by key ID.
	 * @param array<string,mixed>  $release  GitHub release object.
	 * @return array<string,mixed>
	 * @throws RuntimeException On any violation; converted into a WP_Error by verify().
	 */
	public static function verify_or_throw( string $raw, string $envelope, array $keys, array $release ): array {
		if ( strlen( $raw ) > self::MAX_BYTES || strlen( $envelope ) > 1024 || ! function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
			throw new RuntimeException( 'Signature check unavailable or metadata too large.' );
		}
		$sig = json_decode( $envelope, true, 16, JSON_THROW_ON_ERROR );
		self::unique_keys( $envelope );
		if ( ! is_array( $sig ) || 2 !== count( $sig ) ) {
			throw new RuntimeException( 'Invalid signature envelope.' );
		}
		$key_id = is_string( $sig['key_id'] ?? null ) ? $sig['key_id'] : '';
		// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding raw Ed25519 key/signature bytes.
		$key       = base64_decode( $keys[ $key_id ] ?? '', true );
		$signature = base64_decode( is_string( $sig['signature'] ?? null ) ? $sig['signature'] : '', true );
		// phpcs:enable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( ! self::valid_key_id( $key_id ) || ! is_string( $key ) || 32 !== strlen( $key ) || ! is_string( $signature ) || 64 !== strlen( $signature ) || ! sodium_crypto_sign_verify_detached( $signature, $raw, $key ) ) {
			throw new RuntimeException( 'Unknown key or invalid release signature.' );
		}
		$document = json_decode( $raw, false, 32, JSON_THROW_ON_ERROR );
		self::unique_keys( $raw );
		if ( ! $document instanceof stdClass || 8 !== count( get_object_vars( $document ) ) ) {
			throw new RuntimeException( 'Invalid manifest format.' );
		}

		$source = self::source();
		$tag    = $document->tag ?? null;
		if ( ! self::stable_release( $release ) || 1 !== ( $document->schema ?? null )
			|| ( $document->repository ?? null ) !== $source['repository']
			|| ( $document->repository_id ?? null ) !== $source['repository_id']
			|| ( $document->release_id ?? null ) !== $release['id']
			|| $release['tag_name'] !== $tag ) {
			throw new RuntimeException( 'Release identity does not match the signature.' );
		}

		$packages = $document->packages ?? null;
		$commit   = $document->commit ?? null;
		$issued   = $document->issued_at ?? null;
		if ( ! is_string( $commit ) || ! preg_match( '/^[a-f0-9]{40}$/D', $commit )
			|| ! is_int( $issued ) || $issued <= 0 || $issued > time() + 300
			|| ! is_array( $packages ) || 1 !== count( $packages ) || ! $packages[0] instanceof stdClass ) {
			throw new RuntimeException( 'Invalid manifest format.' );
		}

		$package = get_object_vars( $packages[0] );
		$assets  = is_array( $release['assets'] ?? null ) ? $release['assets'] : array();
		self::check_package( $package, $assets, $source['allowed_slugs'] );
		if ( $source['main_slug'] !== $package['slug'] || $package['version'] !== $tag ) {
			throw new RuntimeException( 'Main plugin and release tag contradict each other.' );
		}

		$data             = get_object_vars( $document );
		$data['packages'] = array( $package );
		return $data;
	}

	/**
	 * Validates one package entry against schema, allow-list and release assets.
	 *
	 * @param array<string,mixed> $package One manifest package entry.
	 * @param array<mixed>        $assets  Release assets.
	 * @param array<int,string>   $allowed Slugs this installation manages.
	 * @throws RuntimeException On any violation.
	 */
	private static function check_package( array $package, array $assets, array $allowed ): void {
		if ( 9 !== count( $package ) ) {
			throw new RuntimeException( 'Invalid package entry.' );
		}
		$slug    = is_string( $package['slug'] ?? null ) ? $package['slug'] : '';
		$version = is_string( $package['version'] ?? null ) ? $package['version'] : '';
		$sha     = is_string( $package['sha256'] ?? null ) ? $package['sha256'] : '';
		if ( ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug ) || ! in_array( $slug, $allowed, true ) || ! self::valid_version( $version ) || ( $package['filename'] ?? '' ) !== "$slug-$version.zip" || ( $package['main_file'] ?? '' ) !== "$slug.php" || ! preg_match( '/^[a-f0-9]{64}$/D', $sha ) || ! is_int( $package['asset_id'] ?? null ) || $package['asset_id'] <= 0 || ! is_int( $package['bytes'] ?? null ) || $package['bytes'] < 1 || $package['bytes'] > 52428800 ) {
			throw new RuntimeException( 'Invalid package entry.' );
		}
		foreach ( array( 'requires_php', 'requires_wp' ) as $field ) {
			if ( ! is_string( $package[ $field ] ?? null ) || ! preg_match( '/^\d+(?:\.\d+){1,3}$/D', $package[ $field ] ) ) {
				throw new RuntimeException( 'Minimum version missing.' );
			}
		}
		$matching = array_values(
			array_filter(
				$assets,
				static fn ( $asset ) => is_array( $asset ) && ( ( $asset['id'] ?? null ) === $package['asset_id'] || ( $asset['name'] ?? '' ) === $package['filename'] )
			)
		);
		if ( 1 !== count( $matching ) || ( $matching[0]['name'] ?? null ) !== $package['filename'] || ( $matching[0]['id'] ?? null ) !== $package['asset_id'] || ( $matching[0]['size'] ?? null ) !== $package['bytes'] ) {
			throw new RuntimeException( 'Release asset does not match the signed package.' );
		}
		$digest = $matching[0]['digest'] ?? null;
		if ( null !== $digest && 'sha256:' . $sha !== $digest ) {
			throw new RuntimeException( 'Release asset digest does not match the signed package.' );
		}
	}

	/**
	 * Rejects duplicate object keys before json_decode()'s last-key-wins interpretation is used.
	 *
	 * @throws RuntimeException For duplicate keys.
	 */
	private static function unique_keys( string $json ): void {
		if ( false === preg_match_all( '/"(?:[^"\\\\]|\\\\.)*"|[{}\[\]:,]/s', $json, $matches ) ) {
			throw new RuntimeException( 'Cannot validate JSON keys.' );
		}
		$tokens = $matches[0];
		$stack  = array();
		foreach ( $tokens as $index => $token ) {
			if ( '{' === $token || '[' === $token ) {
				$stack[] = array();
			} elseif ( '}' === $token || ']' === $token ) {
				array_pop( $stack );
			} elseif ( str_starts_with( $token, '"' ) && ( $tokens[ $index + 1 ] ?? '' ) === ':' ) {
				$key = (string) json_decode( $token, true, 2, JSON_THROW_ON_ERROR );
				$top = count( $stack ) - 1;
				if ( isset( $stack[ $top ][ $key ] ) ) {
					throw new RuntimeException( 'Duplicate JSON key.' );
				}
				$stack[ $top ][ $key ] = true;
			}
		}
	}

	/**
	 * Package entry for a slug.
	 *
	 * @param array<string,mixed> $manifest Verified manifest.
	 * @return array<string,mixed>|null
	 */
	public static function package( array $manifest, string $slug ): ?array {
		$packages = is_array( $manifest['packages'] ?? null ) ? $manifest['packages'] : array();
		foreach ( $packages as $package ) {
			if ( is_array( $package ) && ( $package['slug'] ?? null ) === $slug ) {
				return $package;
			}
		}
		return null;
	}

	/**
	 * Download URL derived from the local identity, never from API-provided URLs.
	 *
	 * @param array<string,mixed> $manifest Verified manifest.
	 * @param array<string,mixed> $package  Package entry.
	 */
	public static function url( array $manifest, array $package ): string {
		return 'https://github.com/' . self::source()['repository'] . '/releases/download/' . rawurlencode( (string) $manifest['tag'] ) . '/' . rawurlencode( (string) $package['filename'] );
	}
}
