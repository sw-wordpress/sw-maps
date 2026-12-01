<?php
/**
 * Validates the exact file handed to WordPress before any extraction.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Update;

use RuntimeException;
use Throwable;
use WP_Error;
use ZipArchive;

final class Package {

	/**
	 * Verifies hash, size, archive structure and plugin headers.
	 *
	 * @param string              $file    Downloaded ZIP.
	 * @param array<string,mixed> $package Signed package entry.
	 * @return true|WP_Error
	 */
	public static function verify( string $file, array $package ): true|WP_Error {
		clearstatcache( true, $file );
		$valid_size = is_file( $file ) && filesize( $file ) === $package['bytes'];
		$hash       = $valid_size ? hash_file( 'sha256', $file ) : false;
		if ( ! class_exists( ZipArchive::class ) || ! is_string( $hash ) || ! hash_equals( (string) $package['sha256'], $hash ) ) {
			return new WP_Error( 'invalid_update_file', __( 'ZIP size or SHA-256 does not match, or ZIP verification is unavailable.', 'sw-maps' ) );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $file ) ) {
			return new WP_Error( 'invalid_update_zip', __( 'Invalid ZIP archive.', 'sw-maps' ) );
		}
		try {
			self::inspect( $zip, $package );
			return true;
		} catch ( Throwable $error ) {
			return new WP_Error( 'unsafe_update_zip', __( 'The update package failed the safety checks.', 'sw-maps' ), array( 'reason' => $error->getMessage() ) );
		} finally {
			$zip->close();
		}
	}

	/**
	 * Structural inspection of the archive.
	 *
	 * @param ZipArchive          $zip     Opened archive.
	 * @param array<string,mixed> $package Signed package entry.
	 * @throws RuntimeException On any violation.
	 */
	public static function inspect( ZipArchive $zip, array $package ): void {
		$count = $zip->count();
		if ( $count < 1 || $count > 10000 ) {
			throw new RuntimeException( 'Too many ZIP entries.' );
		}
		$slug  = (string) $package['slug'];
		$total = 0;
		$seen  = array();
		foreach ( range( 0, $count - 1 ) as $index ) {
			$stat = $zip->statIndex( $index );
			if ( false === $stat ) {
				throw new RuntimeException( 'ZIP entry unreadable.' );
			}
			$name       = $stat['name'];
			$directory  = str_ends_with( $name, '/' );
			$parts      = explode( '/', $directory ? substr( $name, 0, -1 ) : $name );
			$key        = strtolower( implode( '/', $parts ) );
			$opsys      = 0;
			$attributes = 0;
			if ( ! $zip->getExternalAttributesIndex( $index, $opsys, $attributes ) ) {
				throw new RuntimeException( 'ZIP file type unreadable.' );
			}
			$mode = ( $attributes >> 16 ) & 0170000;
			if ( $parts[0] !== $slug || preg_match( '/[\\\\:\x00-\x1f]/', $name ) || in_array( '..', $parts, true ) || in_array( '.', $parts, true ) || in_array( '', $parts, true ) || array_key_exists( $key, $seen ) || ( 0 !== $mode && ( $directory ? 0040000 : 0100000 ) !== $mode ) || ( 1 === count( $parts ) && ! $directory ) || ! empty( $stat['encryption_method'] ) ) {
				throw new RuntimeException( 'Unsafe ZIP path or file type.' );
			}
			foreach ( $parts as $part ) {
				if ( preg_match( '/[^A-Za-z0-9._@+ -]/', $part )
					|| str_ends_with( $part, ' ' )
					|| str_ends_with( $part, '.' )
					|| preg_match( '/^(?:con|prn|aux|nul|com[1-9]|lpt[1-9])(?:\.|$)/i', $part ) ) {
					throw new RuntimeException( 'Unsafe ZIP path component.' );
				}
			}
			$seen[ $key ] = $directory;
			$total       += $stat['size'];
			if ( $total > 262144000 || $stat['size'] > max( 1048576, 200 * $stat['comp_size'] ) ) {
				throw new RuntimeException( 'Extraction limit exceeded.' );
			}
		}
		foreach ( array_keys( $seen ) as $path ) {
			for ( $parent = dirname( (string) $path ); '.' !== $parent; $parent = dirname( $parent ) ) {
				if ( false === ( $seen[ $parent ] ?? null ) ) {
					throw new RuntimeException( 'ZIP directory collides with a regular file.' );
				}
			}
		}
		// WordPress parses plugin headers from the first 8 KiB.
		$main = $zip->getFromName( $slug . '/' . $package['main_file'], 8192 );
		if ( ! is_string( $main ) || ! preg_match( '/^[ \t\/*#@]*Plugin Name:\s*\S.+$/mi', $main ) ) {
			throw new RuntimeException( 'Plugin main file missing.' );
		}
		foreach ( array(
			'Version'           => 'version',
			'Requires PHP'      => 'requires_php',
			'Requires at least' => 'requires_wp',
		) as $header => $field ) {
			if ( 1 !== preg_match_all( '/^[ \t\/*#@]*' . preg_quote( $header, '/' ) . ':[ \t]*(.+)$/mi', $main, $match ) || trim( $match[1][0], " \t\r\n*/" ) !== $package[ $field ] ) {
				throw new RuntimeException( 'Plugin header contradicts the manifest: ' . $header );
			}
		}
	}
}
