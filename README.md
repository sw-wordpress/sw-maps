# SW Maps

Interaktive Karten für WordPress mit Markern, Linien und Flächen. OpenStreetMap ist ohne API-Schlüssel vorkonfiguriert; eigene Rasterkachelanbieter und Raster-PMTiles-Archive lassen sich ebenfalls verwenden.

[Benutzerhandbuch](https://sw-wordpress.github.io/sw-maps/) · [Changelog](https://sw-wordpress.github.io/sw-maps/Changelog.html) · [Downloads](https://github.com/sw-wordpress/sw-maps/releases) · [Fehler melden](https://github.com/sw-wordpress/sw-maps/issues)

## Funktionen

- **Karten bearbeiten:** Marker setzen und verschieben, Linien und Flächen zeichnen, Standorte in Layern organisieren. Farben, Symbole und Bilder aus der WordPress-Mediathek zuweisen.
- **Karten einbinden:** per WordPress-Block **SW Map**, Shortcode oder PHP. Mehrere Karten auf einer Seite sind möglich.
- **Standorte anzeigen:** Popups, Standortliste, Suche, Kategoriefilter und optionales Marker-Clustering. Große Karten können Standorte für den sichtbaren Ausschnitt nachladen.
- **Daten übernehmen:** GeoJSON, GPX und CSV mit Vorschau und Feldzuordnung importieren; Karten aus WP Go Maps und MapPress als Entwürfe migrieren.
- **Daten weitergeben:** GeoJSON, CSV für Punkte oder eine Plugin-Datei zum Übertragen ganzer Karten exportieren. Medien und Zugangsdaten sind nicht Bestandteil der Plugin-Datei.
- **Zugriffe steuern:** aufgabenbezogene Berechtigungen, deutsche und englische Oberfläche, Unterstützung für WordPress-Multisite. Das Plugin enthält keine Telemetrie.

## Einblicke

### Karte auf der Website

![SW-Maps-Karte von Berlin und Umgebung mit roten Markern und einem Kategoriefilter oberhalb der Karte](pages/frontend.png)

Die Beispielkarte zeigt Standorte auf OpenStreetMap und einen Kategoriefilter.

### Karteneditor

![SW-Maps-Editor mit Layer- und Standortliste links, Karte mit Markern in der Mitte und Karteneinstellungen rechts](pages/editor.png)

Im Editor lassen sich Standorte und Layer verwalten sowie Startansicht und Darstellung der Karte festlegen.

*Die Screenshots zeigen die englische Oberfläche. Im Editor ist noch die Entwicklungsversionsnummer 0.1.0 zu sehen.*

## Voraussetzungen

- WordPress **6.4 oder neuer**
- PHP **8.2 oder neuer**
- Eine von WordPress unterstützte MySQL-/MariaDB-Installation mit utf8mb4 und InnoDB

Einzelsite und Multisite werden unterstützt. Composer und Node.js sind nur für die Entwicklung und den Build erforderlich, nicht zur Installation des fertigen Plugin-ZIPs. Weitere Anforderungen stehen in [Abhängigkeiten](docs/dependencies.md).

## Installation

**Version 1.0.0 ist vorbereitet, aber noch nicht veröffentlicht.** Bis zur Veröffentlichung lässt sich ein Installationspaket mit `make dist` bauen; siehe [Mitentwickeln](#mitentwickeln).

Sobald ein Release verfügbar ist:

1. Unter [Downloads](https://github.com/sw-wordpress/sw-maps/releases) das gebaute Plugin-ZIP `sw-maps-<version>.zip` herunterladen. Die automatisch angebotenen GitHub-Quellcodearchive sind kein Ersatz für das Installationspaket.
2. In WordPress **Plugins → Installieren → Plugin hochladen** öffnen und das ZIP auswählen.
3. Installieren und **SW Maps** aktivieren. OpenStreetMap ist bereits als Kartenanbieter eingerichtet.

Weitere Hinweise: [Installation und erste Schritte](https://sw-wordpress.github.io/sw-maps/getting-started.html).

## Die erste Karte

1. Unter **SW Maps → Karten** auf **Neue Karte** klicken. Im Editor den Titel setzen und einen Layer für die Standorte anlegen oder auswählen.
2. Mit **Marker setzen** einen Standort auf der Karte hinzufügen. Die gewünschte Startansicht übernehmen, den Kartenstatus auf **Veröffentlicht** setzen und **Speichern**.
3. In einer Seite oder einem Beitrag den Block **SW Map** einfügen und die Karte auswählen.

Alternativ einen Shortcode verwenden; `12` durch die ID der eigenen Karte ersetzen:

```text
[sw_map id="12"]
```

[Einbindung und Berechtigungen](https://sw-wordpress.github.io/sw-maps/getting-started.html#einbinden) · [Karteneditor](https://sw-wordpress.github.io/sw-maps/editor.html) · [Importformate](https://sw-wordpress.github.io/sw-maps/import-formats.html) · [Migration](https://sw-wordpress.github.io/sw-maps/migration.html)

## Kartenanbieter und Datenschutz

Die Hintergrundkacheln werden vom eingestellten Anbieter geladen. Dabei kontaktiert der Browser der Besucher dessen Server. Optional stehen **Click-to-load** und die Anbindung an die **WP Consent API** zur Verfügung. Selbst gehostete Rasterkacheln und Raster-PMTiles-Archive sind ebenfalls möglich.

Anbieterbedingungen und die eigene Datenschutzkonfiguration müssen zum jeweiligen Einsatz passen. Details: [Anbieter und Datenschutz](https://sw-wordpress.github.io/sw-maps/providers-and-privacy.html).

## Hilfe und Fehlerberichte

Bei Problemen zuerst die [Fehlerbehebung](https://sw-wordpress.github.io/sw-maps/troubleshooting.html) und den **Systemstatus** im Plugin prüfen. Für [Fehlerberichte](https://github.com/sw-wordpress/sw-maps/issues) bitte WordPress-/PHP-/Plugin-Version, Schritte zum Nachstellen und die genaue Fehlermeldung angeben – keine Zugangsdaten oder personenbezogenen Daten veröffentlichen.

## Mitentwickeln

Für einen Quellcode-Checkout werden zusätzlich Composer, Node.js gemäß `.nvmrc` und die [Buildwerkzeuge](docs/development.md) benötigt:

```bash
composer install
make build
make dist
```

`make dist` erzeugt und prüft das installierbare ZIP unter `dist/`.

- [Entwicklung, Tests und Coverage](docs/development.md)
- [PHP-API, Hooks, REST und WP-CLI](https://sw-wordpress.github.io/sw-maps/developers.html)
- [Projektregeln](AGENTS.md), [Codestil](CODE-STYLE.md) und [Produktplan](docs/PLAN.md)
- [Offene Aufgaben](TODO.md) und [erledigte Arbeiten](DONE.md)
- [Release-Notes-Entwurf für 1.0.0](docs/RELEASE-NOTES-1.0.0.md) und [Release-/Update-Betrieb](docs/GITHUB-UPDATES-BETRIEB.md)

## Lizenz

[GPL-2.0-or-later](LICENSE). Lizenzhinweise der mitgelieferten Fremdbibliotheken und Schriften: [THIRD-PARTY-NOTICES.txt](THIRD-PARTY-NOTICES.txt). Die OpenStreetMap-Quellenangabe bleibt in den Karten und Screenshots sichtbar.

---

Open source by Stefan Warnat – free to use, free to change, better together.
