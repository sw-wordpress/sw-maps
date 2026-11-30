<?php
/**
 * Thin WordPress policy adapter. No state reads or network activity on frontend requests.
 * Offers come from the locally cached, signed manifest only; installation stays in WordPress core.
 *
 * @package sw-maps
 */

declare(strict_types=1);

namespace SWMaps\WordPress\Update;

use stdClass;
use WP_Error;

final class Provider {

	public const AJAX_ACTION = 'swmap_check_github_updates';
	public const NONCE       = 'swmap_verified_updates';
	public const HANDLE      = 'swmap-verified-updates';
	public const MIGRATED    = 'swmap_verified_updates_migrated';

	public static function init(): void {
		add_filter( 'auto_update_plugin', array( self::class, 'automatic' ), PHP_INT_MAX, 2 );
		add_filter( 'plugin_auto_update_setting_html', array( self::class, 'automatic_html' ), 10, 2 );
		add_filter( 'upgrader_pre_download', array( self::class, 'download_guard' ), PHP_INT_MAX, 4 );
		add_filter( 'site_transient_update_plugins', array( self::class, 'offers' ) );
		add_filter( 'pre_set_site_transient_update_plugins', array( self::class, 'without_own_offers' ) );
		add_filter( 'update_plugins_github.com', array( self::class, 'update_uri' ), 10, 3 );
		add_filter( 'plugins_api', array( self::class, 'details' ), 10, 3 );
		add_filter( 'plugin_row_meta', array( self::class, 'row_meta' ), 10, 2 );
		add_action( 'admin_init', array( self::class, 'migrate' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( self::class, 'ajax_check' ) );
	}

	/**
	 * Plugins managed by this provider (basename => identity).
	 *
	 * @return array<string,array{slug:string,version:string}>
	 */
	public static function descriptors(): array {
		/**
		 * Filters the plugin identities managed by the verified GitHub provider (tests only).
		 *
		 * @param array<string,array{slug:string,version:string}> $descriptors Basename => identity.
		 */
		return (array) apply_filters( 'swmap_verified_update_descriptors', require __DIR__ . '/Config/descriptors.php' );
	}

	private static function uri(): string {
		return 'https://github.com/' . Manifest::source()['repository'];
	}

	/**
	 * Automatic installation of our plugin is never allowed, even for stale cached offers.
	 *
	 * @param mixed  $allowed Previous decision.
	 * @param object $item    Update offer.
	 */
	public static function automatic( mixed $allowed, object $item ): mixed {
		$plugin = isset( $item->plugin ) && is_string( $item->plugin ) ? $item->plugin : '';
		return isset( self::descriptors()[ $plugin ] ) ? false : $allowed;
	}

	public static function automatic_html( string $html, string $file ): string {
		return isset( self::descriptors()[ $file ] ) ? esc_html__( 'Manual updates only', 'sw-maps' ) : $html;
	}

	/**
	 * Gate in front of core's download: only a manually triggered, nonce-protected native update gets the verified ZIP.
	 *
	 * @param mixed               $reply    Previous reply.
	 * @param string              $url      Expected package URL.
	 * @param mixed               $upgrader Upgrader instance.
	 * @param array<string,mixed> $extra    Hook extra (plugin basename).
	 */
	public static function download_guard( mixed $reply, string $url, mixed $upgrader, array $extra = array() ): mixed {
		$plugin     = isset( $extra['plugin'] ) && is_string( $extra['plugin'] ) ? $extra['plugin'] : '';
		$descriptor = self::descriptors()[ $plugin ] ?? null;
		// Also catch a known provider URL when hook_extra is missing or was tampered with.
		$provider_url = str_starts_with( $url, self::uri() . '/releases/download/' );
		if ( null === $descriptor && ! $provider_url ) {
			return $reply;
		}
		if ( null === $descriptor || ! Service::interactive() ) {
			return new WP_Error( 'manual_update_required', __( 'GitHub installation is only allowed manually in the WordPress backend.', 'sw-maps' ) );
		}
		$skin = is_object( $upgrader ) && isset( $upgrader->skin ) && is_object( $upgrader->skin ) ? $upgrader->skin : null;
		if ( $skin instanceof \Automatic_Upgrader_Skin && ! $skin instanceof \WP_Ajax_Upgrader_Skin ) {
			return new WP_Error( 'manual_update_required', __( 'Automatic GitHub installation is blocked.', 'sw-maps' ) );
		}
		// Core authenticated the native single/bulk/updates-AJAX action before invoking its upgrader; check it again.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The nonce is verified below against the per-action nonce name.
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : '';
		$nonce  = '';
		if ( isset( $_REQUEST['_ajax_nonce'] ) && is_string( $_REQUEST['_ajax_nonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_REQUEST['_ajax_nonce'] ) );
		} elseif ( isset( $_REQUEST['_wpnonce'] ) && is_string( $_REQUEST['_wpnonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$nonce_actions = array(
			'upgrade-plugin'  => 'upgrade-plugin_' . $plugin,
			'update-plugin'   => 'updates',
			'update-selected' => 'bulk-update-plugins',
		);
		if ( ! isset( $nonce_actions[ $action ] ) || ( 'update-plugin' === $action ) !== wp_doing_ajax() || ! wp_verify_nonce( $nonce, $nonce_actions[ $action ] ) ) {
			return new WP_Error( 'manual_update_required', __( 'No valid manual WordPress update request.', 'sw-maps' ) );
		}
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$installed = WP_PLUGIN_DIR . '/' . $plugin;
		if ( is_file( $installed ) ) {
			$descriptor['version'] = (string) get_plugin_data( $installed, false, false )['Version'];
		}
		return Service::download( $url, $descriptor );
	}

	/**
	 * Injects the cached, verified offer for our own plugin; foreign entries stay untouched.
	 *
	 * @param mixed $transient The update_plugins site transient.
	 */
	public static function offers( mixed $transient ): mixed {
		if ( ! is_admin() || ! $transient instanceof stdClass || ! Service::interactive() ) {
			return $transient;
		}
		self::without_own_offers( $transient );
		$checked = isset( $transient->checked ) && is_array( $transient->checked ) ? $transient->checked : array();
		foreach ( self::descriptors() as $file => $descriptor ) {
			if ( ! isset( $checked[ $file ] ) || ! is_string( $checked[ $file ] ) ) {
				continue;
			}
			$manifest = Service::verified_snapshot();
			if ( is_wp_error( $manifest ) ) {
				continue;
			}
			$package = Manifest::package( $manifest, $descriptor['slug'] );
			if ( null === $package || ! Service::compatible( $package ) ) {
				continue;
			}
			$offer  = (object) array(
				'id'           => self::uri(),
				'slug'         => $descriptor['slug'],
				'plugin'       => $file,
				'new_version'  => $package['version'],
				'version'      => $package['version'],
				'url'          => self::uri() . '/releases',
				'package'      => Manifest::url( $manifest, $package ),
				'requires'     => $package['requires_wp'],
				'requires_php' => $package['requires_php'],
				'autoupdate'   => false,
			);
			$bucket = version_compare( (string) $package['version'], (string) $checked[ $file ], '>' ) ? 'response' : 'no_update';
			if ( ! isset( $transient->{$bucket} ) || ! is_array( $transient->{$bucket} ) ) {
				$transient->{$bucket} = array();
			}
			$transient->{$bucket}[ $file ] = $offer;
		}
		return $transient;
	}

	/**
	 * Update URI hook for github.com: answers only for our own plugin and URI, from the local cache.
	 *
	 * @param mixed               $reply Previous reply.
	 * @param array<string,mixed> $data  Plugin header data.
	 * @param string              $file  Plugin basename.
	 */
	public static function update_uri( mixed $reply, array $data, string $file ): mixed {
		if ( ! isset( self::descriptors()[ $file ] ) || ( $data['UpdateURI'] ?? '' ) !== self::uri() ) {
			return $reply;
		}
		$transient = self::offers(
			(object) array(
				'checked'   => array( $file => $data['Version'] ?? '0' ),
				'response'  => array(),
				'no_update' => array(),
			)
		);
		return $transient instanceof stdClass ? ( $transient->response[ $file ] ?? $transient->no_update[ $file ] ?? false ) : false;
	}

	/**
	 * Plugin details dialog from cached data only.
	 *
	 * @param mixed  $reply  Previous reply.
	 * @param string $action API action.
	 * @param mixed  $args   API arguments.
	 */
	public static function details( mixed $reply, string $action, mixed $args ): mixed {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || ! Service::interactive() ) {
			return $reply;
		}
		foreach ( self::descriptors() as $file => $descriptor ) {
			if ( ( $args->slug ?? '' ) !== $descriptor['slug'] ) {
				continue;
			}
			$offers = self::offers( (object) array( 'checked' => array( $file => $descriptor['version'] ) ) );
			$offer  = is_object( $offers ) ? ( $offers->response[ $file ] ?? $offers->no_update[ $file ] ?? null ) : null;
			if ( $offer instanceof stdClass ) {
				return (object) array(
					'name'          => $descriptor['slug'],
					'slug'          => $descriptor['slug'],
					'version'       => $offer->new_version,
					'requires'      => $offer->requires,
					'requires_php'  => $offer->requires_php,
					'download_link' => $offer->package,
					'sections'      => array( 'description' => esc_html__( 'Signed GitHub release. Install only manually through WordPress.', 'sw-maps' ) ),
				);
			}
			return new WP_Error( 'swmap_no_verified_release', __( 'No verified release information is available.', 'sw-maps' ) );
		}
		return $reply;
	}

	/**
	 * Check button and status in the plugin's own row of the native plugin list.
	 *
	 * @param array<int|string,string> $meta Row meta links.
	 * @param string                   $file Plugin basename.
	 * @return array<int|string,string>
	 */
	public static function row_meta( array $meta, string $file ): array {
		if ( ! self::on_plugins_screen() || ! isset( self::descriptors()[ $file ] ) || ! Service::interactive() ) {
			return $meta;
		}
		$meta[] = '<button type="button" class="button-link" id="swmap-verified-updates-check">' . esc_html__( 'Check for updates now', 'sw-maps' ) . '</button>'
			. ' <span id="swmap-verified-updates-result" role="status" aria-live="polite" hidden></span>'
			. ' <span id="swmap-verified-updates-status">' . esc_html( self::status_text() ) . '</span>';
		return $meta;
	}

	/**
	 * Human readable state from the local cache (no request).
	 */
	public static function status_text(): string {
		if ( ! Service::ready() ) {
			return Service::configuration_message();
		}
		$state = Store::read();
		if ( empty( $state['last_success'] ) ) {
			$text = __( 'No verified update check yet.', 'sw-maps' );
		} else {
			/* translators: %s: time span, e.g. "2 hours" */
			$text = sprintf( __( 'Last verified check: %s ago.', 'sw-maps' ), human_time_diff( (int) $state['last_success'] ) );
		}
		if ( ! empty( $state['error'] ) && is_string( $state['error'] ) ) {
			/* translators: %s: error message */
			$text .= ' ' . sprintf( __( 'Last error: %s', 'sw-maps' ), $state['error'] );
		}
		return $text;
	}

	/**
	 * AJAX endpoint: nonce + update_plugins; GitHub is only contacted by Service::check().
	 */
	public static function ajax_check(): void {
		check_ajax_referer( self::NONCE, 'nonce' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Exact comparison of the HTTP method.
		if ( ! wp_doing_ajax() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_send_json_error( array( 'message' => __( 'The update check requires a POST request.', 'sw-maps' ) ), 405 );
		}
		$manual = isset( $_POST['manual'] ) && '1' === $_POST['manual'];
		$result = Service::check( $manual );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
					'status'  => Service::interactive() ? self::status_text() : null,
				)
			);
		}
		wp_send_json_success( $result + array( 'status' => self::status_text() ) );
	}

	/**
	 * Loads the deferred check script for authorised interactive sessions only.
	 */
	public static function enqueue(): void {
		if ( ! self::on_plugins_screen() || ! Service::interactive() ) {
			return;
		}
		$state = Store::read();
		wp_enqueue_script( self::HANDLE, SWMAPS_URL . 'assets/js/swmaps-updates.js', array(), SWMAPS_VERSION, true );
		wp_add_inline_script(
			self::HANDLE,
			'window.swmapVerifiedUpdates=' . wp_json_encode(
				array(
					'url'      => admin_url( 'admin-ajax.php' ),
					'action'   => self::AJAX_ACTION,
					'nonce'    => wp_create_nonce( self::NONCE ),
					'due'      => Service::ready() && time() - (int) ( $state['last_attempt'] ?? 0 ) >= DAY_IN_SECONDS,
					'messages' => array(
						'checking' => __( 'Checking signed releases …', 'sw-maps' ),
						'failed'   => __( 'GitHub could not be reached. Please try again later.', 'sw-maps' ),
					),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * One-time cleanup of automatic-update selections and cached offers of this plugin.
	 */
	public static function migrate(): void {
		if ( ! Service::interactive() || get_site_option( self::MIGRATED, false ) ) {
			return;
		}
		self::clear_automatic_selection();
		self::clear_offers();
		if ( is_multisite() ) {
			update_site_option( self::MIGRATED, 1 );
		} else {
			update_option( self::MIGRATED, 1, false );
		}
	}

	private static function clear_automatic_selection(): void {
		$selected = get_site_option( 'auto_update_plugins', array() );
		if ( is_array( $selected ) ) {
			update_site_option( 'auto_update_plugins', array_values( array_diff( $selected, array_keys( self::descriptors() ) ) ) );
		}
	}

	private static function on_plugins_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return null !== $screen && in_array( $screen->id, array( 'plugins', 'plugins-network' ), true );
	}

	/** Native offers live only in the read filter so Core cannot persist an executable offer. */
	public static function without_own_offers( mixed $transient ): mixed {
		if ( $transient instanceof stdClass ) {
			foreach ( array_keys( self::descriptors() ) as $file ) {
				foreach ( array( 'response', 'no_update' ) as $bucket ) {
					if ( isset( $transient->{$bucket} ) && is_array( $transient->{$bucket} ) ) {
						unset( $transient->{$bucket}[ $file ] );
					}
				}
			}
		}
		return $transient;
	}

	private static function clear_offers(): void {
		$transient = self::without_own_offers( get_site_transient( 'update_plugins' ) );
		if ( $transient instanceof stdClass ) {
			set_site_transient( 'update_plugins', $transient );
		}
	}

	/**
	 * Removes executable cached offers before this plugin's guards stop loading; foreign offers stay.
	 */
	public static function deactivate(): void {
		self::clear_automatic_selection();
		remove_filter( 'site_transient_update_plugins', array( self::class, 'offers' ) );
		self::clear_offers();
	}

	/**
	 * Removes every option this component created (uninstall).
	 */
	public static function uninstall(): void {
		self::deactivate();
		delete_site_option( Store::STATE );
		delete_site_option( Store::LOCK );
		delete_option( Store::STATE );
		delete_option( Store::LOCK );
		delete_site_option( self::MIGRATED );
	}
}
