# Importformate

Importiert wird im Karteneditor über **Import** (neuer Layer, Ergänzen, Aktualisieren per externer ID, Ersetzen) oder direkt an der Markerliste eines Layers; Bedienung siehe [Karteneditor](editor.md#import). Ganze Karten kommen über die Plugin-Datei oder die [Migration](migration.md).

## GeoJSON
- RFC 7946: `FeatureCollection`, einzelnes `Feature` oder nackte Geometrie. Koordinaten in WGS84, Reihenfolge `[Länge, Breite]`.
- Punkte, Linien, Flächen und ihre Multi-Varianten. Eine `GeometryCollection` wird in einzelne Standorte zerlegt (Hinweis im Bericht); verschachtelte Collections werden abgelehnt.
- Eigenschaften werden den Feldern zugeordnet (siehe unten). Ein [Eigenschaftsfilter](editor.md#geojson-nach-eigenschaften-filtern) und Layernamen aus Eigenschaften sind möglich.

## GPX
- GPX 1.0 und 1.1: Wegpunkte werden Marker, Routen Linien, Tracks Linien (ein Teil je Segment, mehrere Segmente als Multi-Linie).
- `name` wird Titel, `desc` bzw. `cmt` Beschreibung.
- Dateien mit `DOCTYPE` oder Entities werden abgelehnt.

## CSV
- Erste Zeile mit Spaltennamen, jede weitere Zeile ein Marker. Nur Punkte.
- Trennzeichen `,` `;` Tab oder `|`, Dezimaltrenner `.` oder `,` (müssen sich unterscheiden).
- Die Koordinatenspalten werden am Namen erkannt: Länge `lon`, `lng`, `long`, `longitude`, `x`, `länge`, `längengrad`; Breite `lat`, `latitude`, `y`, `breite`, `breitengrad`. Andere Namen im Dialog wählen.
- Übrige Spalten lassen sich als Zusatzfelder (Bezeichnung/Wert) übernehmen.

## Feldzuordnung
Die Vorschau schlägt die Zuordnung vor; sie lässt sich ändern.

| Feld | erkannte Namen |
|---|---|
| Titel | `title`, `name`, `label`, `titel` |
| Beschreibung | `description`, `desc`, `cmt`, `beschreibung`, `info` |
| Adresse | `address`, `addr`, `adresse` |
| Link | `link`, `url`, `website`, `web` (nur `http(s)`, `mailto`, `tel`) |
| Externe ID | `external_id`, `id`, `uid`, `guid` (für *Aktualisieren per externer ID*) |

Texte werden als reiner Text übernommen. Bilder und Symbole werden nie importiert; Spalten wie `image` oder `icon` lösen einen Hinweis aus.

## Grenzen
5 MiB je Datei, höchstens „Standorte pro Layer“ (*Einstellungen*) Standorte, 200 000 Koordinaten insgesamt, höchstens 100 000 je Geometrie (auch bei Multi-Geometrien), Verschachtelungstiefe 32. Geometrien außerhalb ±180° Länge bzw. der Web-Mercator-Grenzen werden abgelehnt. Die wirksamen Werte zeigt der *Systemstatus*.

## Plugin-Datei
Die Plugin-Datei (`*.json`, *Exportieren → Plugin-Datei (JSON)* in der Kartenliste) überträgt ganze Karten mit Layern, Stilen, Kategorien und Standorten zwischen Sites. Sie enthält keine Zugangsdaten und keine Medien; importierte Karten sind Entwürfe. Format: [REST-API](../docs/rest-api.md#export-m3).

Zum Einlesen in der Kartenliste **Kartendatei importieren** wählen, nicht den Importdialog im Editor. Nach dem Import den Kartenanbieter prüfen und bei Bedarf neu wählen: Die übernommene Karte verwendet zunächst den Standardanbieter, nicht die Anbieterzuordnung der Quellsite. Symbole und Bilder müssen neu zugewiesen werden.

---

Open source by Stefan Warnat – free to use, free to change, better together.
