#!/usr/bin/env bash
# Build the versioned ZIP and prepare a local release commit and tag.
set -euo pipefail
cd "$(dirname "$0")/.."
VERSION="${SWMAPS_RELEASE_VERSION:?usage: make release VERSION=1.2.3}"
git symbolic-ref --quiet HEAD >/dev/null
[[ -z "$(git status --porcelain)" ]] || { echo "Commit or stash local changes first." >&2; exit 1; }
if git show-ref --verify --quiet "refs/tags/$VERSION"; then
  echo "Tag $VERSION already exists." >&2
  exit 1
fi
php <<'PHP'
<?php
declare(strict_types=1);

use SWMaps\WordPress\Update\Manifest;

require 'packages/wordpress/src/Update/Manifest.php';
$version = getenv('SWMAPS_RELEASE_VERSION');
$file = 'sw-maps.php';
$source = file_get_contents($file);
$header = '/^( \* Version:[ \t]+)([0-9.]+)$/m';
$constant = "/^(define\( 'SWMAPS_VERSION', ')([0-9.]+)(' \);)$/m";
if (!is_string($version) || !Manifest::valid_version($version) || !is_string($source)
    || preg_match_all($header, $source, $headers) !== 1 || preg_match_all($constant, $source, $constants) !== 1
    || $headers[2][0] !== $constants[2][0] || version_compare($version, $headers[2][0], '<')) {
    fwrite(STDERR, "Invalid release version, inconsistent plugin headers, or downgrade.\n");
    exit(1);
}
foreach ([$header, $constant] as $pattern) {
    $source = preg_replace_callback($pattern, static fn (array $match): string => $match[1] . $version . ($match[3] ?? ''), $source);
}
if (file_put_contents($file, $source) !== strlen($source)) {
    fwrite(STDERR, "Failed to write plugin version.\n");
    exit(1);
}
PHP

make dist
if ! git diff --quiet -- sw-maps.php; then
  git commit --only -m "Release $VERSION" -- sw-maps.php
fi
git tag -a "$VERSION" -m "SW Maps $VERSION"
echo "Local tag $VERSION is ready. Push the release commit and tag to trigger the signed release workflow."
