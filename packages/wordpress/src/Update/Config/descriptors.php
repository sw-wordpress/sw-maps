<?php
/**
 * Local plugin identities. No requests or option reads.
 *
 * @package sw-maps
 */

declare(strict_types=1);

return array(
	// uninstall.php runs without the plugin's constants.
	defined( 'SWMAPS_FILE' ) ? plugin_basename( SWMAPS_FILE ) : 'sw-maps/sw-maps.php' => array(
		'slug'    => 'sw-maps',
		'version' => defined( 'SWMAPS_VERSION' ) ? SWMAPS_VERSION : '0',
	),
);
