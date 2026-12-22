# SW Maps

Interaktive Karten für WordPress: Marker, Linien, Flächen, GPX/GeoJSON/CSV. OpenStreetMap ohne API-Schlüssel, frei wählbare Kartenanbieter, selbst gehostet möglich, keine Telemetrie.

Benutzerhandbuch: [GitHub Pages](https://sw-wordpress.github.io/sw-maps/) ([Markdown im Repository](pages/README.md)). Plan: [docs/PLAN.md](docs/PLAN.md), offene Arbeit: [TODO.md](TODO.md), erledigt: [DONE.md](DONE.md).

## Voraussetzungen
PHP 8.2+, WordPress 6.4+, MySQL/MariaDB wie von WordPress 6.4 verlangt (utf8mb4, InnoDB; Details in [docs/dependencies.md](docs/dependencies.md)), Einzelsite oder Multisite.

## Entwicklung
```bash
composer install && npm ci --prefix apps/admin
make build              # Admin-App und Renderer
composer check          # PHPCS, PHPStan, PHPUnit
bin/test-db.sh start    # Wegwerf-MariaDB für Integrationstests
make dist               # Release-ZIP
```
Details: [docs/development.md](docs/development.md).

## Release

Die geplante Erstveröffentlichung 1.0.0 ist als [Release-Notes-Entwurf](docs/RELEASE-NOTES-1.0.0.md) vorbereitet. Der [Dokumentationsabgleich](docs/DOCUMENTATION-AUDIT-1.0.md) hält Korrekturen und noch offene Veröffentlichungsschritte fest.

`make dist` baut und prüft das installierbare ZIP. `make release VERSION=1.2.3` bereitet einen lokalen Release-Tag vor. Einrichtung der Signierung, Veröffentlichung und Schlüsselrotation stehen in der [Betriebsanleitung](docs/GITHUB-UPDATES-BETRIEB.md).

## Lizenz
GPL-2.0-or-later. Mitgelieferte Fremdbibliotheken: [THIRD-PARTY-NOTICES.txt](THIRD-PARTY-NOTICES.txt).
