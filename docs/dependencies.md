# Abhängigkeiten und Referenzabgleich (M0-01 bis M0-03)

## Abgleich mit SW BackupIt (Stand der Prüfung)
Übernommen: Monorepo-Struktur (`apps/admin`, `packages/*`, `bin`, `docs`, `pages`, `tests/wp`), Composer-Skripte (`test`, `stan`, `cs`, `cs:wp`, `test:wp`, `check`), PHPCS PSR-12 (Core) und WPCS (Adapter), PHPStan Level 8 mit `tests/phpstan`-Stubs, strenges Coverage-Gate (> 80 %, nicht >=) für PHP (Clover-Merge) und JS (`check-coverage.mjs`), `bin/test-db.sh`, `bin/i18n.sh`, Workflows `tests.yml` und `security-audit.yml`, Mozart-Prefixing, `.editorconfig`.
Nicht übernommen: Backup/Restore-Logik, Restore-App, Update-Mechanismus (X-01).

## Versionen
| Bereich | Version | Anmerkung |
|---|---|---|
| PHP | >= 8.2 | wie BackupIt |
| WordPress | >= 6.4 | wie BackupIt |
| Datenbank | MySQL / MariaDB wie WordPress 6.4 (MySQL 5.5.5+, MariaDB 10.0+) | utf8mb4, InnoDB; getestet mit MariaDB 11.4. BackupIt nennt keine konkreten Versionen („MySQL or MariaDB“), die Untergrenze folgt daher WordPress. Indexlängen ≤ 190 Zeichen (utf8mb4). |
| Node | ^22.13 / ^24 | wie BackupIt (`engines`) |
| Vue / Quasar / Pinia / Router / I18n | 3.5 / 2.x / Pinia / 5 / 11 | wie BackupIt |
| Vite / Vitest / TypeScript | 8 / 5 / 6 | wie BackupIt |
| PHPUnit / PHPStan | 11 / 2 | wie BackupIt |
| OpenLayers | `ol` 10.x | siehe unten |

## OpenLayers und PMTiles (M0-03)
- `ol` 10.x: Lizenz BSD-2-Clause (GPL-kompatibel), aktiv gepflegt. Gemessene Bundlegrößen (gzip): Frontend-Viewer ≈ 101 KB JS + 2 KB CSS; Budget in `bin/bundle-budget.json` (CI: `node bin/check-bundle-size.mjs`). Editor-Interaktionen (`Draw`, `Modify`, `Snap`) sind nur im Admin-Chunk enthalten, nicht im Frontend-Bundle.
- PMTiles: `pmtiles` 4.x (BSD-3-Clause), nur im Frontend-Viewer, nur Raster-Archive mit eigener `ol`-Anbindung (≈ 5,5 KB gzip; Viewer jetzt 112,4 von 115 KB). Entscheidung und Grenzen: [ADR 0005](adr/0005-pmtiles-raster.md).
- Tile-Nutzung: https://operations.osmfoundation.org/policies/tiles/ (Attribution, kein Prefetch, Hinweis auf Alternativen im Admin).

## Lizenzhinweise (M4-05)
- `THIRD-PARTY-NOTICES.txt` listet alle Fremdbibliotheken und Schriften, die in `assets/admin` und `assets/frontend` ausgeliefert werden, mit vollständigem Lizenztext. Grundlage sind die tatsächlich gebündelten Module und Assets, keine `npm ls`-Liste: `scripts/vite-third-party.mjs` schreibt beim Build `build/third-party/*.json`, `node scripts/third-party-notices.mjs` erzeugt daraus die Datei.
- Nach Abhängigkeitsänderungen `make build` und `node scripts/third-party-notices.mjs` ausführen. CI (`--check` nach `make build`) und `bin/build-zip.sh` brechen ab, wenn die Datei nicht zu den Bundles passt; `bin/verify-zip.sh` verlangt sie im ZIP.
- Pakete ohne eigene Lizenzdatei brauchen den Upstream-Text unter `scripts/third-party-licenses/<paket>.txt` (derzeit `pmtiles`, aus dem PMTiles-Repository).
- Tests: `apps/admin/tests/third-party-notices.test.ts` (Fixtures für Paketerkennung, verschachtelte Lizenzen, Ersatztexte, veraltete Datei); beide Skripte zählen zur JS-Coverage.

## Audits und SonarQube (M4-05)
- `composer audit --locked` und `npm audit` laufen in jedem PR und täglich (`security-audit.yml`). Stand der Prüfung: keine Befunde in Composer, Admin-App, Renderer, Kartenverträgen und E2E.
- SonarQube analysiert Pull Requests (nur neuer Code) und seit M4-05 auch jeden Push auf `main` (gesamter Code). Stand der Prüfung: keine offenen Issues und Security-Hotspots; eine vollständige Analyse von `main` lag bis dahin nicht vor und entsteht mit dem nächsten Merge.

## Automatische Updates (Dependabot)
- `.github/dependabot.yml`: monatlich, gruppiert nach Frontend Libs (npm, Laufzeit), Backend Libs (Composer, Laufzeit), Build Tools (Entwicklung) und GitHub Actions; Major-Updates stehen in eigenen Gruppen. 7 Tage Cooldown (Major 30), Sicherheitsupdates ausgenommen.
- `@types/node` bleibt auf der Major-Version der Node-Version aus `.nvmrc`.
- Dependabot-PRs führen die Quality-Gates aus; der SonarQube-Job läuft dafür nicht (fehlender Secret-Zugriff). Nach npm-Updates der gebündelten Module prüft CI `THIRD-PARTY-NOTICES.txt`; bei Abweichung `node scripts/third-party-notices.mjs` ausführen und committen.
