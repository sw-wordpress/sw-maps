.DEFAULT_GOAL := build

NPM ?= npm
ADMIN_DIR := apps/admin
RENDERER_DIR := packages/renderer-openlayers
DIST_VERSION = $(shell awk '/^ \* Version:/ { print $$NF }' sw-maps.php)
DIST_ZIP = dist/sw-maps-$(DIST_VERSION).zip

# Usage: make release VERSION=1.2.3 (builds the ZIP and tags locally; pushing stays manual).
.PHONY: release
release: export SWMAPS_RELEASE_VERSION = $(VERSION)
release:
	bash bin/release.sh

.PHONY: build
build:
	cd $(RENDERER_DIR) && $(NPM) ci && $(NPM) run build
	cd $(ADMIN_DIR) && $(NPM) ci && $(NPM) run build
	node bin/check-bundle-size.mjs

# Release ZIP exactly as the release workflow builds it. Output: dist/sw-maps-<version>.zip
.PHONY: dist
dist:
	composer validate --strict
	bash bin/build-zip.sh "$(CURDIR)/dist"
	bash bin/verify-zip.sh "$(DIST_ZIP)" "$(notdir $(DIST_ZIP))"
	@echo "Dist file: $(DIST_ZIP)"

# All quality gates (PHP and JS/TS separately, strict > 80 % line coverage each).
.PHONY: check
check:
	composer check
	bash bin/test-js.sh
	bin/i18n.sh check
