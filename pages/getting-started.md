# Erste Schritte

## Installation
Voraussetzungen: WordPress 6.4+, PHP 8.2+, MySQL oder MariaDB wie von WordPress 6.4 verlangt, Einzelsite oder Multisite. ZIP unter *Plugins → Installieren → Plugin hochladen* installieren und aktivieren. Es werden keine Schlüssel und keine Cloud-Dienste benötigt; OpenStreetMap ist vorkonfiguriert.

Updates bietet die Pluginverwaltung an, nachdem ihre Signatur geprüft wurde; installiert werden sie nur manuell ([Betrieb](../docs/GITHUB-UPDATES-BETRIEB.md)). Karten aus WP Go Maps oder MapPress übernimmt die [Migration](migration.md).

## Erste Karte
1. Unter *Karten* **Neue Karte** wählen. Die Entwurfskarte wird direkt angelegt und im Editor geöffnet.
2. Im Reiter *Karte* den Titel ändern. In der Layer-Leiste einen Layer für die Standorte anlegen oder auswählen.
3. Das Werkzeug *Marker setzen* wählen und auf die Karte klicken. Titel und weitere Angaben zum Standort rechts eintragen.
4. Auf *Karte* wechseln, bei Bedarf **Aktuelle Ansicht übernehmen**, den Status auf *Veröffentlicht* setzen und **Speichern**.

## Einbinden
| Weg | Beispiel |
|---|---|
| Block | Block „SW Map“ einfügen, Karte wählen |
| Shortcode | `[sw_map id="12"]`, optional `height="60vh"`, `click_to_load="1"`, `list="0"`, `lazy="0"` |
| PHP | `echo swmap_render_map( 12, array( 'height' => '400px' ) );` |

Standardmäßig enthält die Karte ihre Standortdaten direkt im HTML; dafür ist kein zusätzlicher Datenrequest nötig. Ist **Standorte für den sichtbaren Ausschnitt nachladen** eingeschaltet, werden die Standorte dagegen beim Bewegen der Karte über die REST-API geladen; die Standortliste entfällt in diesem Modus ([Große Karten](editor.md#große-karten)). Das Kartenskript wird nur auf Seiten mit Karte geladen. Entwürfe sehen nur Benutzer mit Bearbeitungsrecht (Vorschau).

## Berechtigungen
Administratoren und Redakteure bearbeiten und veröffentlichen Karten; Anbieter, Einstellungen und Systemstatus bleiben Administratoren vorbehalten (Tabelle unter *Einstellungen*).

---

Open source by Stefan Warnat – free to use, free to change, better together.
