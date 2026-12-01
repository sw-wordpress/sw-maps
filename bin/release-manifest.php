<?php
/**
 * Protected release signing CLI (CI only). Never prints private key material.
 *
 *   release-manifest.php public-key <trusted-keys.php>        add the build key's PUBLIC key to the key ring
 *   release-manifest.php sign <release.json> <zip-dir> <sha>  write sw-plugin-release.json(.sig) for the uploaded ZIPs
 *
 * Environment: SW_PLUGIN_RELEASE_SIGNING_KEY (Base64, 64-byte Sodium secret key), SW_PLUGIN_RELEASE_KEY_ID.
 * Intentionally outside PHPStan's scope like all of bin/ (build and dev scripts, never shipped).
 *
 * @package sw-maps
 */

declare(strict_types=1);

use SWMaps\WordPress\Update\Manifest;
use SWMaps\WordPress\Update\Package;

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}
require_once dirname( __DIR__ ) . '/packages/wordpress/src/Update/Manifest.php';
require_once dirname( __DIR__ ) . '/packages/wordpress/src/Update/Package.php';

/**
 * Plugin header values of a packaged main file.
 *
 * @param string $main Main plugin file contents.
 * @return array<string,string>
 * @throws RuntimeException When a required header is missing.
 */
function swmap_release_headers( string $main ): array {
	$headers = array();
	foreach ( array( 'Version', 'Requires PHP', 'Requires at least' ) as $header ) {
		if ( ! preg_match( '/^[ \t\/*#@]*' . preg_quote( $header, '/' ) . ':\s*(.+)$/mi', $main, $match ) ) {
			throw new RuntimeException( 'Missing plugin header.' );
		}
		$headers[ $header ] = trim( $match[1], " \t\r\n*/" );
	}
	return $headers;
}

/**
 * Sign release assets without loading WordPress.
 *
 * @param array<int,string> $argv Command arguments.
 */
function swmap_sign_release( array $argv ): void {
	try {
		$key    = base64_decode( getenv( 'SW_PLUGIN_RELEASE_SIGNING_KEY' ) ?: '', true );
		$key_id = getenv( 'SW_PLUGIN_RELEASE_KEY_ID' ) ?: '';
		if ( ! function_exists( 'sodium_crypto_sign_detached' ) || ! is_string( $key ) || 64 !== strlen( $key ) || ! Manifest::valid_key_id( $key_id ) ) {
			throw new RuntimeException( 'Release signing key, key ID or Sodium unavailable.' );
		}
		$public    = sodium_crypto_sign_publickey_from_secretkey( $key );
		$challenge = 'SW Maps release signing key check';
		if ( ! sodium_crypto_sign_verify_detached( sodium_crypto_sign_detached( $challenge, $key ), $challenge, $public ) ) {
			throw new RuntimeException( 'Invalid Sodium signing key.' );
		}
		if ( 'public-key' === ( $argv[1] ?? '' ) ) {
			$file = $argv[2] ?? '';
			if ( ! is_file( $file ) ) {
				throw new RuntimeException( 'Existing public keyring path required.' );
			}
			$keys = require $file;
			if ( ! is_array( $keys ) ) {
				throw new RuntimeException( 'Invalid keyring.' );
			}
			if ( array_key_exists( $key_id, $keys ) && base64_encode( $public ) !== $keys[ $key_id ] ) {
				throw new RuntimeException( 'Key ID is already used by a different public key.' );
			}
			$keys[ $key_id ] = base64_encode( $public );
			$contents = "<?php\n/**\n * Public Ed25519 verification keys.\n *\n * @package sw-maps\n */\n\ndeclare(strict_types=1);\n\nreturn array(\n";
			foreach ( $keys as $id => $encoded ) {
				$contents .= "\t" . var_export( $id, true ) . ' => ' . var_export( $encoded, true ) . ",\n";
			}
			swmap_write_release_file( $file, $contents . ");\n" );
			exit( 0 );
		}
		if ( 'sign' !== ( $argv[1] ?? '' ) || 5 !== count( $argv ) ) {
			throw new RuntimeException( 'Usage: release-manifest.php sign <release-json> <zip-directory> <commit-sha>' );
		}
		$release   = json_decode( (string) file_get_contents( $argv[2] ), true, 32, JSON_THROW_ON_ERROR );
		$directory = realpath( $argv[3] );
		$commit    = $argv[4];
		if ( false === $directory || ! preg_match( '/^[a-f0-9]{40}$/D', $commit ) || ! is_array( $release ) || true !== ( $release['draft'] ?? null ) || false !== ( $release['prerelease'] ?? null ) ) {
			throw new RuntimeException( 'Invalid release inputs.' );
		}
		$source = Manifest::source();
		// The draft will become stable only after the CI job uploads its manifest and signature.
		$release['draft'] = false;
		if ( ! Manifest::stable_release( $release ) ) {
			throw new RuntimeException( 'Expected a stable version tag and a valid draft release ID.' );
		}
		$packages = array();
		foreach ( glob( $directory . '/*.zip' ) ?: array() as $file ) {
			$name = basename( $file );
			if ( ! preg_match( '/^(sw-maps)-([0-9.]+)\.zip$/D', $name, $parts ) || $release['tag_name'] !== $parts[2] ) {
				throw new RuntimeException( 'Unexpected release ZIP.' );
			}
			if ( ! in_array( $parts[1], $source['allowed_slugs'], true ) ) {
				throw new RuntimeException( 'Unknown plugin identity.' );
			}
			$assets = array_values( array_filter( $release['assets'] ?? array(), static fn ( $a ) => $a['name'] === $name ) );
			if ( 1 !== count( $assets ) || filesize( $file ) !== $assets[0]['size'] ) {
				throw new RuntimeException( 'Upload every ZIP to the draft release before signing.' );
			}
			$zip = new ZipArchive();
			if ( true !== $zip->open( $file ) ) {
				throw new RuntimeException( 'Cannot read release ZIP.' );
			}
			$main = $zip->getFromName( $parts[1] . '/' . $parts[1] . '.php', 8192 );
			$headers = swmap_release_headers( is_string( $main ) ? $main : '' );
			if ( $parts[2] !== $headers['Version'] ) {
				throw new RuntimeException( 'ZIP filename/version mismatch.' );
			}
			$package = array(
				'slug'         => $parts[1],
				'version'      => $parts[2],
				'filename'     => $name,
				'asset_id'     => $assets[0]['id'],
				'bytes'        => filesize( $file ),
				'sha256'       => hash_file( 'sha256', $file ),
				'main_file'    => $parts[1] . '.php',
				'requires_php' => $headers['Requires PHP'],
				'requires_wp'  => $headers['Requires at least'],
			);
			$digest = $assets[0]['digest'] ?? null;
			if ( null !== $digest && 'sha256:' . $package['sha256'] !== $digest ) {
				throw new RuntimeException( 'The uploaded asset digest does not match the ZIP.' );
			}
			try {
				Package::inspect( $zip, $package );
			} finally {
				$zip->close();
			}
			$packages[] = $package;
		}
		if ( ! $packages ) {
			throw new RuntimeException( 'No packages.' );
		}
		$raw       = json_encode(
			array(
				'schema'        => 1,
				'repository'    => $source['repository'],
				'repository_id' => $source['repository_id'],
				'release_id'    => $release['id'],
				'tag'           => $release['tag_name'],
				'commit'        => $commit,
				'issued_at'     => time(),
				'packages'      => $packages,
			),
			JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
		) . "\n";
		$signature = sodium_crypto_sign_detached( $raw, $key );
		$envelope = json_encode(
			array( 'key_id' => $key_id, 'signature' => base64_encode( $signature ) ),
			JSON_THROW_ON_ERROR
		) . "\n";
		Manifest::verify_or_throw( $raw, $envelope, array( $key_id => base64_encode( $public ) ), $release );
		swmap_write_release_file( $directory . '/sw-plugin-release.json', $raw );
		swmap_write_release_file( $directory . '/sw-plugin-release.json.sig', $envelope );
		sodium_memzero( $key );
	} catch ( Throwable $error ) {
		fwrite( STDERR, 'Release signing failed: ' . $error->getMessage() . "\n" );
		exit( 1 );
	}
}

function swmap_write_release_file( string $file, string $contents ): void {
	if ( file_put_contents( $file, $contents, LOCK_EX ) !== strlen( $contents ) ) {
		throw new RuntimeException( 'Failed to write release artifact.' );
	}
}

swmap_sign_release( $argv );
