# GitHub Pages für das Benutzerhandbuch

## Seitenplan

Die bestehenden neun Seiten unter `pages/` bleiben die einzige Quelle: `README.md` als Funktionsüberblick und Einstieg, danach erste Schritte, Editor, Importformate, Migration, Anbieter/Datenschutz, Fehlerbehebung, Entwicklerhinweise und Changelog. Die VitePress-Umschreibung veröffentlicht `README.md` als Startseite; keine doppelt gepflegte `index.md`. Technische Dokumentation außerhalb von `pages/` bleibt über GitHub-Links erreichbar.

## Build und Veröffentlichung

- `.github/workflows/docs.yml` baut bei Änderungen an `pages/` oder am Workflow auf Pull Requests und `main`; zusätzlich manuell startbar.
- VitePress **1.6.4** (stabiler npm-Tag zum Einrichtungszeitpunkt) wird ausschließlich unter `runner.temp` installiert. Dort entstehen Manifest, Lockdatei, Abhängigkeiten und kopierte Quellen; nichts davon wird ins Repository oder Plugin-ZIP übernommen.
- Pro Lauf wird eine temporäre Lockdatei erzeugt und anschließend `npm ci` verwendet. Die direkte VitePress-Version ist fest; transitive Auflösung ist damit nicht über mehrere Läufe eingefroren. Lifecycle-Skripte der Installation bleiben deaktiviert.
- Der Produktionsbuild prüft interne Links. Nur `main`-Pushes und manuelle Läufe auf `main` dürfen über das Environment `github-pages` veröffentlichen; Pull Requests bauen ohne Deployment.
- Der Build hat nur Leserechte. Ausschließlich der Deployment-Job erhält `pages: write` und `id-token: write`. Deployments laufen nacheinander und werden nicht abgebrochen.
- Pages muss bereits **GitHub Actions** als Quelle verwenden. Der Workflow ändert keine Repository-Einstellungen; ein fehlendes Setup muss administrativ behoben werden.
- Öffentliche Adresse: `https://sw-wordpress.github.io/sw-maps/`, Changelog: `https://sw-wordpress.github.io/sw-maps/Changelog.html`.

## Darstellung und Paketgrenze

Navigation, lokale Suche und Footer sind zentral konfiguriert. Die Theme-Ergänzung macht den VitePress-Footer auch auf Sidebar-Seiten sichtbar und versetzt ihn ab 960 px neben die feste Sidebar. Deshalb steht der Footer nicht zusätzlich in jedem Markdown-Dokument.

`bin/build-zip.sh` paketiert nur explizite Laufzeitpfade; `pages/` und `.github/` gehören nicht dazu. `bin/verify-zip.sh` verbietet Dokumentationsquellen und Buildwerkzeuge im Plugin-ZIP. Für Pages sind keine Änderungen an den Produktabhängigkeiten nötig.

Der Dokumentationsabgleich in `DOCUMENTATION-AUDIT-1.0.md` beschreibt den historischen Stand vor Einführung dieses Workflows; seine damalige 404-Feststellung ist kein aktueller Veröffentlichungsnachweis. Ein erfolgreicher Pages-Build muss separat vom tatsächlichen Deployment und der erreichbaren Website geprüft werden.
