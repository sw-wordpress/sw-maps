# Verifizierte GitHub-Updates

SW Maps bezieht stabile Releases aus `sw-wordpress/sw-maps` (GitHub-ID `1472328761`). Das installierbare Paket heißt `sw-maps-X.Y.Z.zip` und enthält `sw-maps/sw-maps.php`. Release-Tag, Plugin-Header und `SWMAPS_VERSION` verwenden dieselbe dreiteilige numerische Version. Die [Betriebsanleitung](GITHUB-UPDATES-BETRIEB.md) beschreibt den Vertrauensstart und die Veröffentlichung.

## WordPress-Integration

Die Pluginzeile in **Plugins → Installierte Plugins** enthält Schaltfläche und Prüfstatus. In Multisite wird sie in der Netzwerk-Pluginverwaltung angeboten. Eine fällige Hintergrundprüfung startet erst nach dem Laden dieser Seite. Der AJAX-Endpunkt setzt eine angemeldete Sitzung, Nonce, `update_plugins` und erlaubte Dateimodifikationen voraus. Multisite erfordert zusätzlich `manage_network_plugins`. Der gemeinsame AJAX-Endpunkt kann dabei ohne Netzwerk-Screen aufgerufen werden.

Der persistente Versuchszähler gilt pro Installation bzw. Netzwerk. Auch fehlgeschlagene Anfragen verbrauchen den 24-Stunden-Versuch. Die Schaltfläche kann nach 60 Sekunden erneut prüfen. Ein datenbankseitig serialisierter Lock mit zweiminütiger Lease verhindert parallele Aufträge und verspätete Schreibvorgänge eines früheren Besitzers. `GET_LOCK()` muss verfügbar sein. Transient-Löschung setzt die Sperrfrist nicht zurück.

Native Updateangebote und der Detaildialog werden lokal aus dem Cache erzeugt. Nach einer Prüfung zeigt die neu geladene Pluginliste das verfügbare Update. WordPress verarbeitet das Einzelupdate, die AJAX-Aktualisierung und Sammelupdates. SW Maps blockiert die automatische Installation und entfernt eigene Auto-Update-Auswahlen sowie alte native Angebote. Der bisherige SW-Maps-Code hatte keine eigenen Update-Cronjobs oder Installer-Optionen. Beim Deaktivieren werden eigene Angebote aus dem WordPress-Cache entfernt. Fremde Einträge bleiben erhalten.

## Prüfung und Installation

- Der Release-Workflow signiert die unveränderten Bytes von `sw-plugin-release.json`. Die separate Datei `sw-plugin-release.json.sig` liefert die Key-ID und die Ed25519-Signatur. Nur ein lokal verankerter 32-Byte-Public-Key wird für die Prüfung verwendet.
- Das Manifest bindet Repository, numerische Repository-ID, Release-ID, Tag, Commit, Paket-Slug, Version, Asset-ID, Paketname, Größe, SHA-256 und Systemvoraussetzungen. Doppelte JSON-Schlüssel, Drafts, Prereleases und abweichende Asset-Identitäten werden abgelehnt. Nur verifizierte Angebote werden angezeigt. Der höchste bereits verifizierte Stand schützt vor älteren Angeboten, auch nach Cache-Ablauf.
- GitHub-HTTPS-Verbindungen und Weiterleitungen folgen einer Host- und Pfadliste. Es gibt maximal vier Redirects. Metadaten und Manifest sind auf je 256 KiB und fünf Sekunden je HTTP-Aufruf begrenzt, die Signaturdatei auf 1 KiB. Der ZIP-Download bleibt auf die signierte Größe (maximal 50 MiB) und 60 Sekunden je HTTP-Aufruf begrenzt.
- Vor der Installation prüft SW Maps die Signatur erneut. Ein Angebot verfällt spätestens nach sieben Tagen ohne erfolgreiche Prüfung. Die temporäre ZIP-Datei wird auf Größe, Hash, den erwarteten Wurzelordner, sichere Pfade, Dateitypen, Kollisionen, Entpacklimits und die von WordPress gelesenen Plugin-Header geprüft. WordPress extrahiert und installiert die geprüfte Datei. Temporäre Dateien werden nach Gebrauch oder beim Request-Ende bereinigt.
- Frontend, Cron, REST und WP-CLI starten keine GitHub-Prüfung. Bei fehlendem Vertrauensanker, fehlender Signatur oder fehlenden PHP-Erweiterungen Sodium und ZipArchive bleibt die GitHub-Installation gesperrt.

Der Prüfer kann eine neuere Veröffentlichung, die GitHub bei der ersten Prüfung vorenthält, nicht erkennen. Bei einem Wechsel von GitHubs Asset-Hosts kann ein kontrolliertes Plugin-Update erforderlich sein. Private Repositories und GitHub-Tokens in WordPress werden nicht unterstützt.
