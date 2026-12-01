<?php

/**
 * Sign the built ZIP against simulated draft metadata and exercise the production verifier.
 */

declare(strict_types=1);

use SWMaps\WordPress\Update\Manifest;
use SWMaps\WordPress\Update\Package;

$root = dirname(__DIR__, 2);
require $root . '/packages/wordpress/src/Update/Manifest.php';
require $root . '/packages/wordpress/src/Update/Package.php';

$file = $argv[1] ?? '';
if ($argc !== 2 || !is_file($file) || !preg_match('/^sw-maps-([0-9.]+)\.zip$/D', basename($file), $matches)) {
    throw new RuntimeException('Pass exactly one built SW Maps release ZIP.');
}
$directory = sys_get_temp_dir() . '/swmaps-signed-build-' . bin2hex(random_bytes(12));
if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Cannot create private test directory.');
}
try {
    $artifact = $directory . '/' . basename($file);
    if (!copy($file, $artifact)) {
        throw new RuntimeException('Cannot stage artifact.');
    }
    $release = [
        'id' => 42,
        'tag_name' => $matches[1],
        'draft' => true,
        'prerelease' => false,
        'assets' => [[
            'id' => 55,
            'name' => basename($artifact),
            'size' => filesize($artifact),
            'digest' => 'sha256:' . hash_file('sha256', $artifact),
        ]],
    ];
    $metadata = $directory . '/release.json';
    file_put_contents($metadata, json_encode($release, JSON_THROW_ON_ERROR));
    $keypair = sodium_crypto_sign_keypair();
    $env = [
        'SW_PLUGIN_RELEASE_KEY_ID' => 'sw-maps-test',
        'SW_PLUGIN_RELEASE_SIGNING_KEY' => base64_encode(sodium_crypto_sign_secretkey($keypair)),
    ];
    $command = [PHP_BINARY, $root . '/bin/release-manifest.php', 'sign', $metadata, $directory, str_repeat('a', 40)];
    $signed = $directory . '/sw-plugin-release.json';
    $envelope = $signed . '.sig';

    foreach ([[], $env] as $environment) {
        $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, null, $environment);
        if (!is_resource($process)) {
            throw new RuntimeException('Cannot start signer.');
        }
        $exit = proc_close($process);
        if ([] === $environment && (0 === $exit || file_exists($signed) || file_exists($envelope))) {
            throw new RuntimeException('Signer must abort without credentials.');
        }
        if ([] !== $environment && 0 !== $exit) {
            throw new RuntimeException('Signer rejected real build.');
        }
    }

    $release['draft'] = false;
    $keys = [$env['SW_PLUGIN_RELEASE_KEY_ID'] => base64_encode(sodium_crypto_sign_publickey($keypair))];
    sodium_memzero($keypair);
    sodium_memzero($env['SW_PLUGIN_RELEASE_SIGNING_KEY']);
    $manifest = Manifest::verify_or_throw(
        (string) file_get_contents($signed),
        (string) file_get_contents($envelope),
        $keys,
        $release,
    );
    if (true !== Package::verify($artifact, $manifest['packages'][0])) {
        throw new RuntimeException('Runtime rejected real build.');
    }
    echo "Real build signed and verified with a disposable key.\n";
} finally {
    foreach (glob($directory . '/*') ?: [] as $entry) {
        unlink($entry);
    }
    rmdir($directory);
}
