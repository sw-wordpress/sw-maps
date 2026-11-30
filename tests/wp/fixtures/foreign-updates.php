<?php

/**
 * Plugin Name: SW Maps Foreign Update Fixture
 * Version: 2.0.0
 * Update URI: https://github.com/sw-wordpress/other-sw-plugin
 */

declare(strict_types=1);

namespace SWMapsForeignFixture;

const FILE = 'other-sw-plugin/other-sw-plugin.php';
const URI = 'https://github.com/sw-wordpress/other-sw-plugin';
const STATE = 'other_sw_plugin_verified_github_updates_v1';
const LOCK = 'other_sw_plugin_verified_github_updates_lock_v1';

add_filter('update_plugins_github.com', static function ($reply, array $data, string $file) {
    return FILE === $file && URI === ($data['UpdateURI'] ?? null) ? (object) ['new_version' => '3.0.0'] : $reply;
}, 5, 3);

add_filter('upgrader_pre_download', static function ($reply, string $url, $upgrader, array $extra) {
    return FILE === ($extra['plugin'] ?? null) ? '/tmp/foreign.zip' : $reply;
}, 5, 4);
