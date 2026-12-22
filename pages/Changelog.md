# Changelog

## Unreleased

### Other topics

- Root-README nutzerorientiert überarbeitet: Funktionsüberblick, vorhandene Screenshots, Installationsweg, erste Karte, Datenschutz und Hilfe; Entwicklungsdetails nachgeordnet.
- Benutzerhandbuch mit Navigation, lokaler Suche und einheitlichem Footer als GitHub Pages veröffentlichen; isolierter VitePress-Build und automatischer Deployment-Workflow.

## 1.0.0 (vorbereitet, noch nicht veröffentlicht)

### Feature

- Karteneditor mit Markern, Linien, Flächen und Multi-Geometrien; Layer, Kategorien, Stilregeln, getrennte Rahmen-/Füllfarben und eigene Bilder oder Symbole aus der Mediathek.
- Startansicht, Zoomgrenzen und Bedienung pro Karte; Desktop-/Mobilvorschau, Rückgängig/Wiederholen und explizites Speichern.
- Einbindung per WordPress-Block **SW Map**, Shortcode `[sw_map]` oder PHP-Funktion `swmap_render_map()`; mehrere Karten pro Seite.
- Kartenanzeige mit Popups, Standortliste, Suche, Kategoriefiltern und optionalem Marker-Clustering. Suche und Kategoriefilter sind pro Karte abschaltbar; große Karten können Standorte für den sichtbaren Ausschnitt nachladen.
- GeoJSON-, GPX- und CSV-Import mit Vorschau, Feldzuordnung und Validierungsbericht; neue Layer, Ergänzen, Aktualisieren per externer ID oder bestätigtes Ersetzen. GeoJSON-Eigenschaftsfilter und Layernamen aus Eigenschaften.
- Export als GeoJSON, CSV für Punkte oder Plugin-Datei; Übertragung ganzer Karten als neue Entwürfe. Migration aus WP Go Maps und MapPress mit Vorschau und Hinweisen zu nicht übernommenen Inhalten.
- Kartenanbieter mit Verbindungstest und Anzeige externer Ziele; optionales Click-to-load und Einbindung der WP Consent API. Adresssuche über konfigurierbares Nominatim nur auf ausdrückliche Aktion im Editor.
- Deutsche und englische Oberfläche, aufgabenbezogene Berechtigungen, Multisite-Unterstützung, Systemstatus, WP-CLI sowie dokumentierte REST-API und Hook-Verträge.
- Verifizierte GitHub-Updates mit manueller Installation über die WordPress-Pluginverwaltung nach Einrichtung der Updateversorgung.

### Bugs

- Kartenbedienelemente und Popups bleiben unter abweichenden Theme-Farben lesbar; neu gesetzte Marker bleiben während der Bearbeitung ausgewählt.
- Validierungs-, Import- und Speicherfehler abgefangen, unter anderem ungültige REST-Anfragen und gleichzeitiges Anlegen gleichnamiger Karten.
- Verbesserte Darstellung dichter Polygonringe, vereinfachter großer Tracks und nicht auseinanderzoombarer Markergruppen.

### Other topics

- Lokal ausgelieferte Skripte, Symbole und Schriften; Lizenzhinweise der ausgelieferten Fremdbibliotheken im Paket.
- Benutzerhandbuch für Installation, Karteneditor, Datenübernahme, Anbieter, Datenschutz und Fehlerbehebung.
- PHP-/Frontend-Qualitätsprüfungen, WordPress- und Multisite-Tests sowie Browserprüfungen gegen das tatsächlich gebaute Installations-ZIP.

### Dependencies

- Frontend-, PHP- und Entwicklungsabhängigkeiten einschließlich Testumgebung und GitHub Actions aktualisiert; Sicherheitsupdates der Entwicklungswerkzeuge gebündelt übernommen.
