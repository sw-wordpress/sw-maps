# Fehlerbehebung

## Die Karte erscheint nicht
- **Status prüfen:** Besucher sehen nur veröffentlichte Karten. Entwürfe zeigt der Shortcode nur angemeldeten Bearbeitern.
- **ID prüfen:** `[sw_map id="…"]` braucht die ID aus der Kartenliste (*Einbindungscode*).
- **Einwilligung:** Mit WP Consent API lädt die Karte Kacheln erst nach Zustimmung in der Kategorie `marketing`; bis dahin steht ein Hinweis an ihrer Stelle. Ohne Consent-Plugin-Skript bleibt sie leer. Siehe [Anbieter und Datenschutz](providers-and-privacy.md#einwilligung).
- **Click-to-load:** Die Karte lädt erst nach „Karte laden“.
- **Caching und Optimierung:** Plugins, die Skripte zusammenfassen oder verzögern, dürfen `swmaps-viewer.js` nicht verändern. Die Browser-Konsole zeigt Ladefehler.

## Hintergrundkarte fehlt oder ist grau
- Unter *Anbieter* *Verbindung testen*. Ein Fehler dort betrifft den Server; klappt der Test, aber nicht die Anzeige, blockiert der Browser (Content-Security-Policy, Werbeblocker) den Kachelserver.
- Schlüssel: Die im Anbieter genannte Konstante muss in `wp-config.php` definiert sein; *Verbindung testen* zeigt, ob der Schlüssel funktioniert.
- PMTiles: Der Server muss Range-Requests und CORS für die Website erlauben.

## Admin-Oberfläche
- „Die SW-Maps-Oberfläche wurde nicht gebaut“: Installiert ist ein Entwicklungsstand ohne kompilierte Dateien. Das Release-ZIP verwenden.
- Leere Seite oder „Laden fehlgeschlagen“: Die Oberfläche nutzt die WordPress-REST-API (`/wp-json/sw-maps/v1/`). Sicherheits-Plugins oder Server-Regeln, die die REST-API sperren, müssen sie für angemeldete Benutzer zulassen.
- Fehlende Menüpunkte: Sie richten sich nach den Rechten (Tabelle unter *Einstellungen*). Migration und Import brauchen das Recht *Importe ausführen*, Anbieter, Einstellungen und Systemstatus das Recht *Anbieter, Einstellungen, Systemstatus*.

## Import und Migration
| Meldung | Abhilfe |
|---|---|
| Datei zu groß / zu viele Standorte / zu viele Koordinaten | Datei teilen oder „Standorte pro Layer“ in den *Einstellungen* erhöhen; Grenzen siehe [Importformate](import-formats.md#grenzen) |
| Unzulässige XML-Deklarationen | `DOCTYPE` und Entities aus der GPX-Datei entfernen |
| Ungültige Einträge | Bericht prüfen, Datei korrigieren oder *Ungültige Einträge überspringen* wählen |
| Migration: Auswahl überschreitet die Importgrenzen | weniger Karten auf einmal übernehmen oder Grenze erhöhen |

Eine abgelehnte Datei oder Migration schreibt nichts; es muss nichts aufgeräumt werden.

## Adresssuche (Geocoding)
- „Geocoding ist nicht eingerichtet“: In *Einstellungen → Geocoding* einen Kontakt eintragen (vom öffentlichen Nominatim-Server verlangt) oder einen eigenen Server.
- „Zu viele Anfragen“: Der öffentliche Server erlaubt eine Anfrage pro Sekunde.
- Eigener Server im internen Netz: Host unter „Erlaubte Hosts“ eintragen (SSRF-Schutz).
- Serverseitige Anfragen brauchen die PHP-Erweiterung cURL.

## Systemstatus
*Systemstatus* zeigt Plugin- und Schemaversion, Grenzen und auf Knopfdruck die Erreichbarkeit der Anbieter. Steht beim Datenbankschema „Reparatur nötig“: Ist die gespeicherte Version älter als die erwartete, läuft die Aktualisierung beim nächsten Seitenaufruf von selbst; bleibt der Hinweis, steht der Grund im PHP-Fehlerprotokoll. Fehlen Tabellen bei aktueller Version (etwa nach einer unvollständigen Wiederherstellung), legt das Plugin sie nicht neu an: die Tabellen `{prefix}swmap_*` aus der Sicherung zurückspielen ([Datensicherung](../docs/lifecycle.md)). Fehler der REST-API stehen mit dem Präfix `sw-maps:` im PHP-Fehlerprotokoll.
