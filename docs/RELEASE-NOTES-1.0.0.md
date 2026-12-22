# SW Maps 1.0.0 – Release Notes (Entwurf)

Vorbereitung für die erste stabile Veröffentlichung; noch nicht veröffentlicht. Das Veröffentlichungsdatum wird erst beim Release gesetzt.

SW Maps erstellt und verwaltet interaktive Karten in WordPress. OpenStreetMap ist ohne API-Schlüssel vorkonfiguriert; eigene Rasterkachelserver und Raster-PMTiles-Archive lassen sich als Anbieter verwenden. Das Plugin benötigt keine anderen SW-Plugins und enthält keine Telemetrie.

## Feature

- Karteneditor mit Markern, Linien, Flächen und Multi-Geometrien; Layer, Kategorien, Stilregeln, getrennte Rahmen-/Füllfarben und eigene Bilder oder Symbole aus der Mediathek.
- Startansicht, Zoomgrenzen und Bedienung pro Karte; Desktop-/Mobilvorschau, Rückgängig/Wiederholen und explizites Speichern.
- Einbindung per WordPress-Block **SW Map**, Shortcode `[sw_map]` oder PHP-Funktion `swmap_render_map()`; mehrere Karten pro Seite.
- Kartenanzeige mit Popups, Standortliste, Suche, Kategoriefiltern und optionalem Marker-Clustering. Suche und Kategoriefilter sind pro Karte abschaltbar; große Karten können Standorte für den sichtbaren Ausschnitt nachladen.
- GeoJSON-, GPX- und CSV-Import mit Vorschau, Feldzuordnung und Validierungsbericht; neue Layer, Ergänzen, Aktualisieren per externer ID oder bestätigtes Ersetzen. GeoJSON-Eigenschaftsfilter und Layernamen aus Eigenschaften.
- Export als GeoJSON, CSV für Punkte oder Plugin-Datei; Übertragung ganzer Karten als neue Entwürfe. Migration aus WP Go Maps und MapPress mit Vorschau und Hinweisen zu nicht übernommenen Inhalten.
- Kartenanbieter mit Verbindungstest und Anzeige externer Ziele; optionales Click-to-load und Einbindung der WP Consent API. Adresssuche über konfigurierbares Nominatim nur auf ausdrückliche Aktion im Editor.
- Deutsche und englische Oberfläche, aufgabenbezogene Berechtigungen, Multisite-Unterstützung, Systemstatus, WP-CLI sowie dokumentierte REST-API und Hook-Verträge.
- Verifizierte GitHub-Updates mit manueller Installation über die WordPress-Pluginverwaltung nach Einrichtung der Updateversorgung.

## Bugs

- Kartenbedienelemente und Popups bleiben unter abweichenden Theme-Farben lesbar; neu gesetzte Marker bleiben während der Bearbeitung ausgewählt.
- Validierungs-, Import- und Speicherfehler abgefangen, unter anderem ungültige REST-Anfragen und gleichzeitiges Anlegen gleichnamiger Karten.
- Verbesserte Darstellung dichter Polygonringe, vereinfachter großer Tracks und nicht auseinanderzoombarer Markergruppen.

## Other topics

- Lokal ausgelieferte Skripte, Symbole und Schriften; Lizenzhinweise der ausgelieferten Fremdbibliotheken im Paket.
- Benutzerhandbuch für Installation, Karteneditor, Datenübernahme, Anbieter, Datenschutz und Fehlerbehebung.
- PHP-/Frontend-Qualitätsprüfungen, WordPress- und Multisite-Tests sowie Browserprüfungen gegen das tatsächlich gebaute Installations-ZIP.

## Dependencies

- Frontend-, PHP- und Entwicklungsabhängigkeiten einschließlich Testumgebung und GitHub Actions aktualisiert; Sicherheitsupdates der Entwicklungswerkzeuge gebündelt übernommen.

## Voraussetzungen und Installation

- WordPress **6.4 oder neuer**, PHP **8.2 oder neuer**, eine von WordPress unterstützte MySQL-/MariaDB-Installation mit utf8mb4 und InnoDB.
- Das installierbare `sw-maps-1.0.0.zip` aus dem GitHub-Release unter **Plugins → Installieren → Plugin hochladen** installieren und aktivieren. Der Quellcode-Download von GitHub ersetzt das gebaute Plugin-ZIP nicht.
- Node.js und Composer sind auf dem WordPress-Zielhosting nicht erforderlich. Serverseitige Verbindungstests und Geocoding benötigen PHP-cURL.

## Hinweise und Grenzen

- Anbieterbedingungen, externe Requests und die eigene Datenschutzkonfiguration prüfen; Click-to-load ist kein Ersatz für eine erforderliche Einwilligung.
- Importierte Beschreibungen sind reiner Text. Medien und Zugangsdaten sind nicht Bestandteil der Plugin-Datei; Symbole und Bilder nach einer Übertragung neu zuweisen. Migrationen ersetzen bestehende Einbindungen nicht automatisch.
- Der optionale Nachlademodus verzichtet auf die textuelle Standortliste. Für den barrierearmen textuellen Zugang den Standardmodus mit Standortliste verwenden.
- Keine Revisionen oder Bearbeitungssperren: Bei gleichzeitiger Bearbeitung gilt der letzte Speichervorgang.
- Google-Maps-Adapter, Routing und weitere Backlog-Themen gehören nicht zu 1.0.

---

Maintainer-Hinweis (nicht Teil der veröffentlichten Release Notes): Stefans manuelle Prüfung mit dem ZIP aus `make dist` und der zusätzliche Plugin-Durchlauf sind bestätigt. Ein gesonderter manueller Multisite-Test wurde dabei nicht ausdrücklich benannt. Vor der Veröffentlichung `pages/Changelog.md` auf die tatsächliche Version mit Veröffentlichungsdatum umstellen. Der aktuelle Tag-Workflow verwendet diese Datei vollständig als Release-Text; dieser Entwurf wird nicht automatisch eingelesen. Das Release-Skript setzt Version und lokalen Tag, übernimmt aber weder diese Changelog-Umstellung noch den vorgeschriebenen Coauthor-Trailer. Veröffentlichung und etwaige Änderungen an der Release-Automatisierung benötigen eine separate Freigabe.
