#!/usr/bin/env bash
# Builds an installable WordPress plugin ZIP: production Composer dependencies + compiled admin and frontend bundles.
# Usage: bin/build-zip.sh [output-dir]   (needs composer, node/npm, rsync and zip on the BUILD machine only; Docker only
# when runtime Composer packages exist and must be prefixed with Mozart).
# The bundles are rebuilt from source. Only explicitly listed runtime paths are packaged.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="${1:-$ROOT/dist}"
STAGE="$(mktemp -d)"
trap 'rm -r "$STAGE"' EXIT
NAME=sw-maps

# The admin app imports the renderer sources, so the renderer's dependencies (OpenLayers) must be installed first.
echo ">> building the frontend bundle"
(cd "$ROOT/packages/renderer-openlayers" && npm ci --no-audit --no-fund --ignore-scripts && npm run build)
echo ">> building the admin app"
(cd "$ROOT/apps/admin" && npm ci --no-audit --no-fund --ignore-scripts && npm run build)
node "$ROOT/bin/check-bundle-size.mjs"
# The licence notices must describe exactly the bundles that are shipped.
node "$ROOT/scripts/third-party-notices.mjs" --check

echo ">> assembling plugin tree"
mkdir -p "$STAGE/$NAME"
cd "$ROOT"
# Include only runtime trees and entry points. Build outputs are regenerated above.
rsync -aR LICENSE THIRD-PARTY-NOTICES.txt README.md sw-maps.php uninstall.php assets/admin assets/frontend \
  assets/js/swmaps-updates.js blocks languages packages/core/src packages/wordpress/src "$STAGE/$NAME/"

for font in inter jetbrains-mono; do
  cp "$ROOT/apps/admin/node_modules/@fontsource-variable/$font/LICENSE" "$STAGE/$NAME/assets/admin/LICENSE-$font.txt"
done

echo ">> installing production dependencies"
cp "$ROOT/composer.json" "$ROOT/composer.lock" "$STAGE/$NAME/"
(cd "$STAGE/$NAME" && composer validate --strict && composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress --no-scripts)
RUNTIME_PACKAGES="$(php -r 'echo count(json_decode(file_get_contents($argv[1]), true)["packages"]);' "$ROOT/composer.lock")"
if [[ "$RUNTIME_PACKAGES" != "0" ]]; then
  echo ">> isolating $RUNTIME_PACKAGES runtime package(s) with Mozart"
  docker run --rm --user "$(id -u):$(id -g)" -v "$STAGE/$NAME:/project" coenjacobs/mozart:1.2.3 mozart compose
  [[ -f "$STAGE/$NAME/vendor-prefixed/autoload.php" ]]
else
  echo ">> no runtime Composer packages: shipping the optimized autoloader only"
fi
rm -f "$STAGE/$NAME/composer.json" "$STAGE/$NAME/composer.lock"

if [[ -n "$(find "$STAGE/$NAME" -type l -print -quit)" ]]; then
  echo "Release tree contains a symbolic link." >&2
  exit 1
fi

mkdir -p "$OUT"
VERSION="$(grep -m1 "Version:" "$ROOT/sw-maps.php" | awk '{print $NF}')"
# zip -r would update an existing archive and keep files that no longer exist: always start from scratch.
rm -f "$OUT/$NAME-$VERSION.zip"
(cd "$STAGE" && zip -qr "$OUT/$NAME-$VERSION.zip" "$NAME")
echo ">> $OUT/$NAME-$VERSION.zip"
