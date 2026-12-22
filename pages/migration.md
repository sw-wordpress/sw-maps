# Migration aus WP Go Maps und MapPress

Unter **Karten → Migration** übernimmt SW Maps Karten aus WP Go Maps und MapPress. Die Seite steht Nutzern mit dem Recht `swmap_manage_imports` zur Verfügung (standardmäßig Administratoren). Die Datenbanktabellen des Quell-Plugins müssen vorhanden sein; das Plugin selbst muss nicht aktiv oder installiert sein. Seine Daten werden nur gelesen und nicht verändert.

## Ablauf

1. Karten auswählen. Die Tabelle zeigt je Karte die Zahl der Objekte, die übernommen werden, und Hinweise zu allem, was sich ändert oder fehlt.
2. **Als Entwurf übernehmen**. Jede Quellkarte wird zu einer neuen Entwurfskarte mit einem Layer. Höchstens 100 Karten pro Durchlauf wählen; größere Bestände in mehreren Durchläufen übernehmen. Mehrere Karten werden gemeinsam angelegt oder gar nicht (etwa wenn die Importgrenzen in den Einstellungen überschritten sind).
3. Karten im Editor prüfen, Symbole und Bilder neu zuweisen und veröffentlichen.
4. Bisherige Einbindungen (Shortcodes `[wpgmza id=…]` und `[mappress mapid=…]`, Blöcke) in Seiten und Beiträgen durch `[sw_map id=…]` oder den Block **SW Map** ersetzen. Die neuen Shortcodes stehen nach der Migration auf der Seite.

Bereits übernommene Karten sind markiert. Eine erneute Migration legt nach Rückfrage weitere Entwürfe an; vorhandene Karten werden nie überschrieben.

## Was übernommen wird

| | WP Go Maps | MapPress |
|---|---|---|
| Karte | Titel, Startposition, Zoom, Höhe in Pixeln | Titel, Mittelpunkt, Zoom, Höhe in Pixeln |
| Marker | Titel, Beschreibung, Adresse, Link | Titel, Beschreibung, Adresse |
| Formen | Polygone (mit Aussparung), Linien, Kreise, Rechtecke | Linien, Polygone, Kreise, Rechtecke |
| Stil | Farbe, Deckkraft, Linienstärke | Farbe, Deckkraft, Linienstärke |

Die Objekte behalten eine externe ID (`wpgmza-marker-12`, `mappress-poi-3`), über die ein späterer [Upsert-Import](editor.md) sie wiederfindet.

## Hinweise und Grenzen

- **Texte**: Beschreibungen sind in SW Maps reiner Text. HTML-Formatierung wird entfernt, Absätze bleiben als Zeilenumbrüche erhalten. Titel und Adressen, die nur aus Koordinaten bestehen (so benennen beide Plugins neue Marker), werden leer übernommen. Zu lange Texte werden gekürzt.
- **Links**: Nur `http(s)`, `mailto` und `tel` werden übernommen.
- **Symbole und Bilder**: Eigene Markersymbole werden durch den Standard-Pin ersetzt, Bilder nicht übernommen. Beides im Editor neu zuweisen.
- **Kategorien** (WP Go Maps Pro) werden nicht übernommen.
- **Kreise und Rechtecke** werden zu Flächen (Kreise mit 64 Ecken). Liegen sie über der Datumsgrenze, werden sie in zwei Teilflächen geteilt; Kreise nahe den Polen enden an der Kartengrenze (±85,05°).
- **Farben**: Linien- und Füllfarbe sowie Deckkraft und Linienstärke werden übernommen.
- **Nicht übernommen** werden KML-Dateien, Beschriftungen und Bildüberlagerungen (WP Go Maps), nicht freigegebene Besuchereinträge (WP Go Maps) sowie Objekte ohne gültige Geometrie. Karten im Papierkorb der Quell-Plugins erscheinen nicht.
- Gelesen werden die Tabellen `wpgmza*` (WP Go Maps) und `mapp_maps` (MapPress); geprüft mit WP Go Maps 10.2 und MapPress 2.98.
- Leaflet Map wird nicht unterstützt.

---

Open source by Stefan Warnat – free to use, free to change, better together.
