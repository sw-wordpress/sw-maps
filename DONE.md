
- [x] M3-09: Accessibility-Tests: axe über Admin-Routen und Frontend-Karte inkl. Standortliste (hell/dunkel), Tastaturbedienung
  - Ergebnis: `e2e/tests/a11y.spec.ts` (axe-core, WCAG 2 A/AA): alle Admin-Routen (Dashboard, Karten, Anbieter, Einstellungen, Status), der Karteneditor, die Frontend-Karte mit Liste, Legende und Suche sowie ein geöffnetes Popup, jeweils hell und dunkel, ohne Verstöße; Tastaturbedienung der Navigation, der Legende, Suche, Liste und des Popups. Dabei behoben: Kontrast des Sprunglinks im Dunkelmodus, Kontrast der Zusatzzeilen, ARIA-Rolle der Standortlisten im Editor.

- [x] X-01: Verifizierte manuelle GitHub-Updates in der WordPress-Pluginverwaltung und signierbarer Release-Build. [Betriebsanleitung](docs/GITHUB-UPDATES-BETRIEB.md).

- [x] X-04: Dateiimport direkt in einen ausgewählten Layer und Standard-Markersymbol pro Layer. [Anleitung im Karteneditor](pages/editor.md).

- [x] X-05: GeoJSON-Eigenschaftsfilter und Layernamenvorlagen mit responsiver Importvorschau. [Anleitung im Karteneditor](pages/editor.md#geojson-nach-eigenschaften-filtern).

- [x] M4-01: Migration aus WP Go Maps und MapPress (Leaflet Map bewusst nicht, zu geringer Funktionsumfang) als eigener Menüpunkt mit Vorschau, Hinweisen und Migrationsprotokoll. [Anleitung](pages/migration.md), [REST](docs/rest-api.md#migration-m4).

- [x] M4-02: Hook-API Version 1 mit Versionierungsregel, `swmap_import_completed` für alle Importwege, Contract-Tests (`tests/wp/tests/HooksContractTest.php`). Registrierbare Datenquellen nach 1.0 verschoben ([BACKLOG §6](docs/BACKLOG.md)). [Hooks](docs/hooks.md).

- [x] M4-05: Hardening: Audits ohne Befunde, `THIRD-PARTY-NOTICES.txt` aus den tatsächlich gebündelten Modulen (in CI und Release-Build geprüft), SonarQube-Analyse auch für `main` (bisher nur PRs; offene Issues/Hotspots: keine). [Abhängigkeiten](docs/dependencies.md#lizenzhinweise-m4-05).

- [x] M4-03: Dokumentation: [Importformate](pages/import-formats.md), [Fehlerbehebung](pages/troubleshooting.md), [Für Entwickler](pages/developers.md); Installation, README und Entwicklungsdoku aktualisiert.

- [x] M4-04: Übersetzungen de/en geprüft: `bin/i18n.sh check` grün; PO ohne fuzzy/identische/leere Einträge und mit gleichen Platzhaltern; SPA-Kataloge deckungsgleich (426 Schlüssel, gleiche Platzhalter). Anrede: Admin-Oberfläche „du“, Besucher- und Datenschutztexte „Sie“. Korrigiert: Hinweistext beim Aktivieren eines externen Anbieters sprach Administratoren mit „Ihre IP-Adresse“ an.

- [x] M4-07: Qualitätsnachweis: PHPStan Level 8 ohne Baseline (139 Dateien), `composer check` grün; Coverage PHP 94,86 % (4647/4899, Unit + WordPress + Multisite), JS/TS 93,22 % (`map-contracts`), 98,82 % (`renderer-openlayers`), 92,73 % (`apps/admin`). `blocks/map/index.js` ist jetzt in der Messung und getestet (`apps/admin/tests/block-editor.test.ts`).

- [x] M4-06: Vollständiger E2E-Lauf gegen das entpackte Release-ZIP ohne Retries (`bin/test-zip-install.sh … -- --retries=0 --workers=3`): 50 bestanden, 1 übersprungen (Benchmark, einzeln mit `SWMAPS_BENCH=1` ebenfalls bestanden). Der Undo/Redo-Test war instabil (1 von 10 Läufen: echte OSM-Kacheln statt Mock, Klick über eine sofort gemessene Position); behoben, 30 von 30 Läufen bestehen.
