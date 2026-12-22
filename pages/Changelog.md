# Changelog

## Unreleased

### Feature

- Flächen mit eigener Rahmen- und Füllfarbe, pro Standort und als Layer-Standard; die Migration übernimmt beide Farben.
- Migration aus WP Go Maps und MapPress als eigener Menüpunkt: Vorschau mit Hinweisen je Karte, Übernahme als Entwurfskarten, Kennzeichnung bereits übernommener Karten.
- Verifizierte GitHub-Updates für SW Maps mit Prüfschaltfläche, Status und manueller Installation in der WordPress-Pluginverwaltung.

- Karten, Layer und Standorte (Marker, Linien, Flächen) mit eigenen Tabellen, versionierten und multisitefähigen Schema-Migrationen, Löschregeln und Capabilities je Aufgabe.
- REST-API `sw-maps/v1` für Karten, Layer, Standorte, Anbieter, Einstellungen und Systemstatus (objektbezogene Prüfung, Pagination, stabile Fehlercodes).
- Karteneditor (Vue 3, Quasar, OpenLayers): Marker per Klick, Ziehen und Koordinaten, Linien/Flächen zeichnen, Layer, Startansicht, Vorschau Desktop/Mobil, explizites Speichern, Undo/Redo, Warnung bei ungespeicherten Änderungen, Medien-Symbole und -Bilder.
- Einbindung per Shortcode `[sw_map]`, PHP-API `swmap_render_map()` und dynamischem Block `sw-maps/map` (Editor-Vorschau); Daten als sicher kodiertes Inline-JSON, serverseitig gerenderte Standortliste.
- Responsiver OpenLayers-Viewer: Popups nur aus bereinigten Feldern, Zoom/Vollbild/Maßstab, dauerhaft sichtbare Quellenangabe, mehrere Karten pro Seite, Lazy-Initialisierung, Fehlerisolation, reduzierte Bewegung.
- OpenStreetMap vorkonfiguriert, weitere XYZ-Anbieter, Geheimnisse nur als `wp-config`-Konstante, Anzeige externer Requests vor Aktivierung, Verbindungstest.
- Datenschutz: WP Consent API (Kacheln erst nach Einwilligung), Click-to-load, Datenschutztext-Vorschlag; Entwürfe und nicht veröffentlichte Layer werden nie öffentlich ausgeliefert.
- Deutsche und englische Oberfläche (gettext, SPA-Kataloge, Block-Editor-Katalog).

- Oberfläche an SW BackupIt angelehnt: Navigationsleiste mit Einklappen und Dunkelmodus, Seitenköpfe, Karten, Kennzahlen-Kacheln, Statusanzeigen, responsiver Karteneditor.
- Import-Assistent im Karteneditor und REST `POST /imports`: GeoJSON, GPX und CSV mit Vorschau, Feldzuordnung, Validierungsbericht und den Modi neuer Layer, Ergänzen, Upsert nach externer ID und bestätigtes Ersetzen; sichere Parser mit Größen- und Anzahlgrenzen, XML ohne Entities/DTD; Streckenlänge (Haversine) und vereinfachte Darstellungsgeometrien im Core.
- Dateiimport direkt aus einer Layer-Markerliste mit vorausgewähltem Ziel-Layer und Standard-Markersymbol pro Layer.
- Größerer Importdialog mit GeoJSON-Eigenschaftsfilter, Treffer-Vorschau und Layernamen aus Property-Platzhaltern.
- Marker-Clustering im Viewer (pro Karte abschaltbar): Gruppen mit Anzahl, Klick zoomt auf die enthaltenen Marker; Linien und Flächen werden nicht gruppiert.
- Kategorien für Standorte (REST `/categories`): Standardfarbe und -symbol pro Kategorie, Filter-Legende und Suche im Viewer, die Liste und Karte gemeinsam filtern.
- Stile im Editor: Linienstärke, Strichmuster, Deckkraft und Flächenfüllung; Kategorien zuweisen und verwalten; Kaskade Layer → Kategorie → Standort für Farbe und Symbol.
- Layer: Reihenfolge ändern (bestimmt die Zeichenreihenfolge), Layer-Stil (Farbe, Stärke, Muster, Deckkraft) und Zoombegrenzung pro Layer; Basiskarte (Anbieter) und Overlays (Layer) sind getrennt.
- Optionaler AJAX-Modus pro Karte (öffentlicher Endpunkt `/public/maps/{id}/features` mit bbox, Zoom und Kategoriefilter, begrenzte Seitengröße, entprellt und abbrechbar); große Linien und Flächen werden für die Ausgabe vereinfacht (gespeicherte Geometrie unverändert; Filter `swmap_simplify_min_points`, `swmap_simplify_tolerance`).
- PMTiles-Anbieter für Raster-Archive (Verbindungstest, externer Host wird vor der Aktivierung angezeigt); Zusatzfelder (Bezeichnung/Wert) für Standorte, auch aus CSV-Spalten; Streckenlänge (Haversine) im Editor.
- Stilregeln pro Layer (nach Kategorie), Multi-Geometrien per „Teil hinzufügen“, Hover-Tooltip im Viewer.
- Gruppen, die sich nicht durch Zoomen trennen lassen, öffnen eine Auswahlliste der Standorte; REST liefert `length_m` für Linien.
- Export: GeoJSON, CSV (Punkte) und versionierte Plugin-Datei (ohne Zugangsdaten und Medien) je Karte oder für alle Karten; Plugin-Datei importieren (neue Entwurfskarten, Kategorien per Slug).
- SSRF-Schutz für serverseitige Anfragen (Verbindungstests): nur http(s), private und reservierte Netze gesperrt (auch per Redirect), Admin-Allowlist `allowed_hosts` in den Einstellungen (REST).
- Geocoding (Nominatim, nur Admin/Editor per Aktion): Koordinaten zur Adresse und Adresse zur Position mit Bestätigung vor der Übernahme; Server, Kontakt und Allowlist in den Einstellungen, Schlüssel nur aus `wp-config.php`.
- WP-CLI: `wp sw-maps status`, `maps list`, `import` und `export` (Exit-Codes, Rückfragen, JSON-Ausgabe), siehe `docs/cli.md`.
- Diagnose im Systemstatus: Schemazustand, wirksame Grenzen und Erreichbarkeit der aktivierten Anbieter (auf Knopfdruck).
- Löschwarnung mit Export-Hinweis bei „Daten beim Deinstallieren löschen“.
- Barrierefreiheit: Kontrast des Sprunglinks im Dunkelmodus und der Zusatzzeilen, ARIA-Rolle der Standortlisten; automatische axe-Prüfung aller Admin-Routen und der Frontend-Karte (hell/dunkel).
- Große Tracks werden deutlich schneller für die Ausgabe vereinfacht; die Suche im Viewer ist entprellt.
- Standortsuche und Kategoriefilter im Viewer pro Karte abschaltbar.

### Bugs

- Bedienelemente und Popups der Karte bleiben lesbar, wenn das Theme eigene Farben für Schaltflächen und Texte setzt (z. B. weiße Schrift auf weißen Kategorieknöpfen).
- Ein neu gesetzter Marker bleibt ausgewählt; das Standortformular schließt sich nicht mehr während der Eingabe.
- Karteneinstellungen: Schalter stehen rechtsbündig neben ihrer Beschriftung und sind nach Karte, Standorten und Markern gruppiert.
- Textfelder zeigen beim Fokus nur noch einen einzelnen Rahmen statt eines doppelten.
- Das Titelfeld in der Kartenliste entfällt: „Neue Karte“ legt direkt eine Karte „Neue Karte“ bzw. „New map“ an, der Titel wird im Editor gesetzt.
- REST-Anfragen mit einem JSON-Skalar als Body (z. B. `5`) lieferten einen Serverfehler statt eines Validierungsfehlers (400).
- Administrationshinweis beim Aktivieren eines externen Kartenanbieters nennt die IP-Adresse der Besucher statt „Ihre IP-Adresse“.
- Die Schlüsselanleitung vergibt für neu erzeugte SW-Maps-Schlüssel eine aus dem öffentlichen Schlüssel abgeleitete Key-ID.
- Serveranfragen bleiben bei der geprüften IP-Adresse. IPv4-gemappte IPv6-Adressen werden vor der Netzprüfung normalisiert. Gültige DNS-Namen werden von numerischen IP-Schreibweisen unterschieden.
- Dichte Polygonringe bleiben in der Kartenausgabe gültig.
- Das Geocoding-Rate-Limit bleibt auch bei gleichzeitigen Anfragen wirksam.
- WP-CLI validiert Paketimporte mit `--dry-run` ohne Datenbankänderung. JSON-Exporte melden überschrittene Importgrenzen vor dem Download. Paketimporte prüfen das gemeinsame Koordinatenlimit und erhalten numerische Kategorie-Slugs.
- Inter und JetBrains Mono werden im Release-ZIP mitgeliefert.
- Die Admin-Navigation lädt die gestartete SPA beim ersten Wechsel nicht erneut. Browser-Tests scrollen Karten vor koordinatenbasierten Aktionen in den sichtbaren Bereich.

- Gleichzeitiges Anlegen von Karten mit gleichem Titel führt nicht mehr zu einem Serverfehler (Slug-Konflikt wird wiederholt).

### Other topics

- Release Notes für die geplante Erstveröffentlichung 1.0.0 vorbereitet; Benutzerhandbuch zu Kartenanlage, Nachlademodus, sofort gespeicherten Kategorien, Schaltern, Anbieter-Schlüsseln, Importgrenzen, Aktualisierung per externer ID, Kartendateien und Migration abgeglichen; Handbuchübersicht und einheitlichen Open-Source-Footer ergänzt.
- Dependabot-Konfiguration: monatliche, gruppierte Updates (Frontend Libs, Build Tools, Backend Libs, GitHub Actions; Major getrennt) mit 7 Tagen Cooldown.
- Block-Editor-Skript in der JS-Coverage-Messung; E2E-Tests für Undo/Redo und mobile Vorschau nutzen die Kachel-Mocks und warten auf ein stabiles Layout; ESLint ignoriert Playwright-Artefakte.
- Benutzerhandbuch ergänzt: Importformate, Fehlerbehebung, Seite für Entwickler; Installation mit Update- und Migrationshinweis.
- `THIRD-PARTY-NOTICES.txt` mit den Lizenzen aller ausgelieferten Bibliotheken und Schriften, aus dem Build erzeugt und in CI und Release-Build geprüft; SonarQube analysiert zusätzlich jeden Stand von `main`.
- Hook-API in Version 1 festgeschrieben: `swmap_import_completed` meldet Datei-, Paket- und Migrationsimporte mit versionierten Daten; Contract-Tests prüfen Doku und Code. Registrierbare Datenquellen sind auf nach 1.0 verschoben.
- SonarQube wertet die Übersetzungskataloge der Admin-Oberfläche nicht mehr als Code-Duplikation.
- Sicherheits-Fixtures (übergroße/ungültige Geometrien, feindliche Importdateien, Pfadschutz) und Lebenszyklus-Tests (BackupIt-Kompatibilität); `docs/lifecycle.md`.
- Repository-Grundgerüst nach SW-BackupIt-Vorbild: Composer (PSR-4, Mozart-Konfiguration), PHPStan Level 8, PHPCS (PSR-12/WPCS), PHPUnit 11, WordPress-Integrationstests (Einzelsite/Multisite), Vitest mit strikter Coverage-Prüfung (> 80 %), Playwright (WordPress in Docker, Mock-Modus), Makefile, Release-ZIP mit Verifikation, Bundle-Budget, GitHub Actions, SonarQube-Konfiguration.
- Dokumentation: Plan, ADRs, Datenbankschema, REST-Verträge, Hooks, MVP-Abnahme, Benutzerhandbuch.
### Dependencies

- GitHub Actions, Frontend-Bibliotheken, npm-/Composer-Buildwerkzeuge und WordPress-Testumgebung aktualisiert; Sicherheitsupdates für cross-spawn, minimatch, glob und editorconfig gebündelt übernommen. TypeScript bleibt wegen der Kompatibilität mit `vue-tsc` und `typescript-eslint` bei 6.0.

---

Open source by Stefan Warnat – free to use, free to change, better together.
