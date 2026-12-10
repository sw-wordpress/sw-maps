
- [x] M3-09: Accessibility-Tests: axe über Admin-Routen und Frontend-Karte inkl. Standortliste (hell/dunkel), Tastaturbedienung
  - Ergebnis: `e2e/tests/a11y.spec.ts` (axe-core, WCAG 2 A/AA): alle Admin-Routen (Dashboard, Karten, Anbieter, Einstellungen, Status), der Karteneditor, die Frontend-Karte mit Liste, Legende und Suche sowie ein geöffnetes Popup, jeweils hell und dunkel, ohne Verstöße; Tastaturbedienung der Navigation, der Legende, Suche, Liste und des Popups. Dabei behoben: Kontrast des Sprunglinks im Dunkelmodus, Kontrast der Zusatzzeilen, ARIA-Rolle der Standortlisten im Editor.

- [x] X-01: Verifizierte manuelle GitHub-Updates in der WordPress-Pluginverwaltung und signierbarer Release-Build. [Betriebsanleitung](docs/GITHUB-UPDATES-BETRIEB.md).

- [x] X-04: Dateiimport direkt in einen ausgewählten Layer und Standard-Markersymbol pro Layer. [Anleitung im Karteneditor](pages/editor.md).

- [x] X-05: GeoJSON-Eigenschaftsfilter und Layernamenvorlagen mit responsiver Importvorschau. [Anleitung im Karteneditor](pages/editor.md#geojson-nach-eigenschaften-filtern).

- [x] M4-01: Migration aus WP Go Maps und MapPress (Leaflet Map bewusst nicht, zu geringer Funktionsumfang) als eigener Menüpunkt mit Vorschau, Hinweisen und Migrationsprotokoll. [Anleitung](pages/migration.md), [REST](docs/rest-api.md#migration-m4).

- [x] M4-02: Hook-API Version 1 mit Versionierungsregel, `swmap_import_completed` für alle Importwege, Contract-Tests (`tests/wp/tests/HooksContractTest.php`). Registrierbare Datenquellen nach 1.0 verschoben ([BACKLOG §6](docs/BACKLOG.md)). [Hooks](docs/hooks.md).

- [x] M4-05: Hardening: Audits ohne Befunde, `THIRD-PARTY-NOTICES.txt` aus den tatsächlich gebündelten Modulen (in CI und Release-Build geprüft), SonarQube-Analyse auch für `main` (bisher nur PRs; offene Issues/Hotspots: keine). [Abhängigkeiten](docs/dependencies.md#lizenzhinweise-m4-05).

- [x] M4-03: Dokumentation: [Importformate](pages/import-formats.md), [Fehlerbehebung](pages/troubleshooting.md), [Für Entwickler](pages/developers.md); Installation, README und Entwicklungsdoku aktualisiert.
