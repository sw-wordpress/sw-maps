# Dokumentationsprüfung vor 1.0

Ausgangsstand: `78f807c072f5304af4905baf18bc585b268a50ba` auf `main`, geprüft am 22. Dezember 2026. Nur Dokumentation und Release-Text; keine Änderung an Plugin-Code, Versionsfeldern, Tags, Release-Workflow oder Repository-Einstellungen.

## Seitenplan

Die bestehende Gliederung deckt die Anwenderaufgaben ab; keine neue Handbuchseite erforderlich:

- `pages/README.md`: sachlicher Funktionsüberblick und Einstieg in die Anleitungen.
- `getting-started.md`: Installation, erste Karte, Einbindung und Berechtigungen.
- `editor.md`: Layer, Geometrien, Stil, Import und große Karten.
- `import-formats.md`: Formate, Feldzuordnung, Grenzen und Plugin-Datei.
- `migration.md`: Wechsel von WP Go Maps und MapPress, einschließlich Grenzen.
- `providers-and-privacy.md`: Rasteranbieter, Geocoding, Einwilligung und externe Requests.
- `troubleshooting.md`: Diagnose und Wiederherstellung.
- `developers.md`: Verweise auf die technischen Verträge statt duplizierter API-Dokumentation.
- `Changelog.md`: unveröffentlichte Änderungen; Abhängigkeiten gemeinsam unter `Dependencies`.

## Bestätigte Korrekturen

- **Erste Karte:** Die Kartenliste legt beim Klick direkt eine Entwurfskarte mit Standardtitel an und öffnet den Editor. Die bisherige Anleitung verlangte ein nicht mehr vorhandenes Titelfeld in der Liste. Quelle: `apps/admin/src/features/maps/MapsView.vue`, Funktion `create()`; Titel und Status im `MapSettingsForm.vue`.
- **Datenauslieferung:** Die Aussage „kein zusätzlicher Datenrequest“ gilt nur für den Standardmodus. Der optionale Nachlademodus lädt den sichtbaren Ausschnitt und verzichtet auf die textuelle Standortliste. Quellen: `pages/editor.md`, `packages/wordpress/src/Integration/MapPayload.php` und Renderer-Vertrag.
- **Handbuch-Einstieg:** Funktionsüberblick ergänzt; bestehende Anleitungsstruktur erhalten.
- **Footer:** Einheitlicher sichtbarer Open-Source-Text auf allen neun Handbuchseiten ergänzt.
- **Release-Text:** `docs/RELEASE-NOTES-1.0.0.md` als ausdrücklich unveröffentlichter Entwurf mit Voraussetzungen, Installationsweg und Grenzen; keine erfundene Veröffentlichung oder Vergleichsbasis.

## Zusätzlicher Quellenabgleich

Folgende statisch belegten Abweichungen wurden ebenfalls korrigiert:

- Schalter im Editor aktivieren die beschriftete Funktion; die Anleitung hatte ohne Kennzeichnung nur die Wirkung beim Ausschalten beschrieben (`MapSettingsForm.vue`, Renderer und Filter).
- Kategorien werden seitenweit sofort gespeichert oder gelöscht, außerhalb der lokalen Undo-/Redo-Historie (`apps/admin/src/stores/editor.ts`, `saveCategory()` und `removeCategory()`).
- Öffentliche Browser-Schlüssel (`{key}`) von ausschließlich beim serverseitigen Verbindungstest aufgelösten Secrets (`{secret}`) unterschieden (`Provider::resolvedUrlTemplate()`, `toPublicArray()` und `ProviderDiagnostics::check_tiles()`).
- Zusätzlich zum Gesamtlimit von 200 000 Koordinaten das Limit von 100 000 pro Geometrie einschließlich Multi-Geometrien dokumentiert (`GeometryValidator`). Die Standort-Einstellung erhöht diese Grenzen nicht.
- Upsert benötigt passende externe IDs im selben Ziellayer; unbekannte oder fehlende IDs erzeugen neue Standorte. Leere importierte Textfelder überschreiben vorhandene Werte nicht (`ImportService`).
- Einstieg **Kartendatei importieren** in der Kartenliste ergänzt; nach Paketimport Anbieter und Medienzuordnung prüfen (`MapsView.vue`, `PackageImporter::validMap()`).
- Für Migrationen sind erhaltene Quelltabellen ausschlaggebend, keine installierte Plugin-Datei (`WpGoMapsReader`, `MapPressReader`). Höchstens 100 Karten pro Durchlauf (`MigrationService::MAX_MAPS`, `MapExporter::PACKAGE_MAX_MAPS`). Blockname auf **SW Map** korrigiert (`blocks/map/block.json`).

Diese Angaben wurden gegen den Quellcode geprüft, nicht durch neue Import- oder Migrationsversuche auf einer WordPress-Site. Der unabhängige Read-only-Abgleich wurde gegen denselben Ausgangsstand durchgeführt; seine Befunde wurden vor der Übernahme an den jeweiligen Implementierungen gegengeprüft.

## GitHub Pages: noch nicht veröffentlicht

Die Repository-API meldet `build_type: workflow` und die Adresse `https://sw-wordpress.github.io/sw-maps/`. Ein direkter HTTP-Abruf dieser Adresse liefert zum Prüfzeitpunkt **404**. Im geprüften Quellstand existieren weder Pages-Build-/Deploy-Workflow noch VitePress-Konfiguration. Der Ordner `pages/` ist derzeit ein Markdown-Handbuch im Repository, keine nachgewiesen veröffentlichte Website.

Der Aufbau einer Pages-Toolchain oder die Änderung von Repository-Einstellungen ist nicht Bestandteil dieser inhaltlichen Aktualisierung. Ein erfolgreicher Markdown-/Linkcheck ist kein Pages-Produktionsbuild und kein Veröffentlichungsnachweis.

## Validierung der Dokumentation

- Markdown-Vorschau aller neun Handbuchseiten erzeugt; 28 lokale Link-/Ankerziele ohne Fehler geprüft.
- Alle neun Seiten im Chromium-Browser geöffnet; jeweils genau ein sichtbarer Open-Source-Footer nachgewiesen. Das ist eine lokale Markdown-Vorschau, kein Pages-Build.
- `git diff --check` ohne Befund. Änderungen ausschließlich an Markdown-Dateien; keine Produktcodeänderung.
- Bereits vorhandenen erfolgreichen Hauptbranch-Lauf `51096137484` für Ausgangs-SHA `78f807c` eingesehen (PHP, Frontend, echtes Installations-ZIP, Playwright, SonarQube). Vorhandene Style-/Toolingwarnungen und übersprungene Tests sind kein neuer Release-Reifenachweis; diese Dokumentationsprüfung behauptet keine erneute vollständige Produktabnahme.

## Grenzen der Release-Vorbereitung

- Stefan bestätigt die Abnahme mit dem von `make dist` erzeugten ZIP und einen zusätzlichen eigenen Plugin-Durchlauf. Ein gesonderter manueller Multisite-Lauf wurde nicht ausdrücklich benannt; die kombinierte Aufgabe M4-08 wird daher nicht pauschal als vollständig erledigt markiert.
- Die Zielversion 1.0 entspricht diesem Auftrag; im Plugin bleiben Header und Konstante bis zur tatsächlichen Release-Vorbereitung unverändert bei 0.1.0. Es gibt im geprüften Repository weder bestehende Release-Tags noch veröffentlichte GitHub-Releases.
- `bin/release.sh` setzt derzeit Plugin-Version, lokalen Commit und Tag, aber kein Veröffentlichungsdatum im Changelog und keinen vorgeschriebenen Coauthor-Trailer. Diese Punkte vor einem freigegebenen Release klären; das Skript wurde hier nicht verändert oder ausgeführt.
- `.github/workflows/release.yml` übernimmt derzeit den vollständigen Inhalt von `pages/Changelog.md` als Release-Text. Der separate Entwurf wird nicht automatisch verwendet. Vor Veröffentlichung den tatsächlich gewünschten Text und die Changelog-Umstellung auf Version/Datum abstimmen.
- Kein Release, kein Tag und kein Merge durch diese Vorbereitung.
