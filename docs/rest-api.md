# REST-API `sw-maps/v1` (M0-06)

Authentifizierung: Cookie + REST-Nonce (`X-WP-Nonce`). Alle Endpunkte haben einen `permission_callback`; objektbezogene Prüfung im Service. Öffentliche Endpunkte (`/public/...`, M2) liefern nur freigegebene Felder.

## Konventionen
- JSON, UTF-8. IDs sind Ganzzahlen. Zeiten ISO 8601 UTC.
- Pagination: `page` (>= 1, Standard 1), `per_page` (1..100, Standard 20; Features 1..500, Standard 100). Header `X-WP-Total`, `X-WP-TotalPages`.
- Fehler: `{ "code": "swmap_…", "message": "…", "data": { "status": 4xx, "details"?: [...] } }`.

| Code | HTTP | Bedeutung |
|---|---|---|
| `swmap_invalid_param` | 400 | Validierung fehlgeschlagen (`details` = Liste Feld/Meldung) |
| `swmap_invalid_geometry` | 400 | Ungültige Koordinaten/Geometrie |
| `rest_forbidden` | 401/403 | keine Berechtigung |
| `swmap_not_found` | 404 | Objekt nicht gefunden |
| `swmap_conflict` | 409 | z. B. Slug bereits vergeben |
| `swmap_limit_exceeded` | 413 | Limit überschritten |

## Endpunkte (M1)
| Methode | Route | Capability | Antwort |
|---|---|---|---|
| GET | `/maps` (`search`, `status`, `page`, `per_page`) | `swmap_edit_maps` | Liste `Map` |
| POST | `/maps` (`title`, `description?`, `slug?`) | `swmap_edit_maps` | `Map` (201) |
| GET/PATCH/DELETE | `/maps/{id}` | lesen/ändern: `swmap_edit_maps`; Status `published` setzen: `swmap_publish_maps` | `Map` / 204 |
| POST | `/maps/{id}/duplicate` | `swmap_edit_maps` | `Map` (201) |
| GET/POST | `/maps/{id}/layers` | `swmap_manage_layers` | Liste/`Layer` |
| GET/PATCH/DELETE | `/layers/{id}` | `swmap_manage_layers` | `Layer` / 204 |
| GET/POST | `/layers/{id}/features` (`page`, `per_page`) | `swmap_edit_maps` | Liste/`Feature` |
| GET/PATCH/DELETE | `/features/{id}` | `swmap_edit_maps` | `Feature` / 204 |
| GET | `/providers` | `swmap_edit_maps` (Karteneditoren erhalten nur `id, type, name, public_config, enabled`; mit `swmap_manage_system` zusätzlich `secret_constant`, `secret_defined`, `external_requests`) | Liste `Provider` |
| POST | `/providers`, GET/PATCH/DELETE `/providers/{id}` | `swmap_manage_system` | `Provider` |
| POST | `/providers/{id}/test` | `swmap_manage_system` | `{ ok, status, message }` |
| GET/POST | `/categories` | lesen: `swmap_edit_maps`; anlegen: `swmap_manage_layers` | Liste/`Category` (201) |
| PATCH/DELETE | `/categories/{id}` | `swmap_manage_layers` | `Category` / 204 |
| GET/PATCH | `/settings` | `swmap_manage_system` | `Settings` |
| GET | `/status` | `swmap_manage_system` | Systemstatus inkl. `schema_ok` und `limits` |
| POST | `/status/providers` | `swmap_manage_system` | Erreichbarkeit der aktivierten Anbieter (`providers[]`: `ok`, `status`, `message`, `host`); kontaktiert die Anbieter nur auf Anforderung |

Standorte enthalten `length_m` (Länge von Linien in Metern, Haversine; 0 sonst; nur lesend).

Kategorien sind seitenweit (`id`, `slug`, `title`, `style` mit `color` und `icon`); Standorte tragen `categories` (Liste von IDs, beim Schreiben ersetzend; ohne Schlüssel unverändert). Löschen einer Kategorie entfernt die Zuordnungen. Das öffentliche Payload enthält nur Kategorien, die auf der Karte verwendet werden. Der Viewer zeigt sie als Filter-Legende mit Symbol und Farbe (nicht nur Farbe).

Öffentlich (ohne Anmeldung, nur veröffentlichte Karten mit aktivierter Einstellung `ajax`, sonst 404): `GET /public/maps/{id}/features?bbox=minLon,minLat,maxLon,maxLat&zoom=&categories=1,2&page=&per_page=` (Standard 200, maximal 500 je Seite) (`minLon` > `maxLon` steht für einen Ausschnitt über die Datumsgrenze) liefert `{ layers: [{ id, features }], total, page, total_pages }` nur für sichtbare, veröffentlichte Layer. Der Viewer fragt entprellt (250 ms) und bricht die vorherige Anfrage ab; Linien und Flächen werden passend zum Zoom vereinfacht (Feld `simplified`). Im AJAX-Modus enthält das Inline-Payload keine Standorte (`ajaxUrl` stattdessen) und die Standortliste entfällt; Entwurfsvorschauen bleiben inline.

Anbieter: `type` ist `xyz` oder `pmtiles` (bei `pmtiles` enthält `public_config.urlTemplate` die URL der `.pmtiles`-Datei; Kachelgröße, Schlüssel und Secret entfallen; der Typ ist nach dem Anlegen unveränderlich).

## Geocoding (M3)
`POST /geocoding/search` (`{ query }`, 3 bis 200 Zeichen) und `POST /geocoding/reverse` (`{ lon, lat }`) für Nutzer mit `swmap_edit_maps`; Antwort `{ results: [{ label, lon, lat }] }` bzw. `{ result }`. Fehler: `swmap_geocoding_failed` mit `data.reason` (`not_configured` 422, `invalid_query` 400, `rate_limited` 429, `unavailable` 502, `not_allowed` 422). Nur per Aktion (kein Autocomplete); das Ergebnis wird erst nach Bestätigung im Editor übernommen. Einstellungen (`/settings`): `geocoder_url` (Standard der öffentliche Nominatim-Server, auch selbst gehostet), `geocoder_contact` (für den öffentlichen Server erforderlich, steht im User-Agent), `allowed_hosts`; ein optionaler Schlüssel kommt ausschließlich aus der Konstante `SWMAP_GEOCODER_KEY` in `wp-config.php` (`geocoder_key_defined` zeigt nur, ob sie existiert). Der öffentliche Server wird auf eine Anfrage pro Sekunde begrenzt (seine Nutzungsrichtlinie).

## Export (M3)
- `GET /maps/{id}/export?format=json|geojson|csv&layer_id=` (`swmap_manage_imports` plus Bearbeitungsrecht): Antwort `{ filename, mime_type, content }`; der Client bietet den Text als Download an. `geojson` und `csv` (nur Punkte, Formelzeichen am Zellenanfang mit `'` entschärft) sind Austauschformate; `json` ist die **Plugin-Datei**.
- `GET /export` (`swmap_manage_system`): Plugin-Datei aller Karten. Die JSON-Exporte verwenden die Paketgrenzen des Imports (100 Karten, 5 MiB, 200 000 Koordinaten, Feature-Limits). Bei Überschreitung antwortet die API mit `swmap_export_rejected` (HTTP 422). Für größere Bestände einzelne Karten exportieren oder eine [Datenbanksicherung](lifecycle.md) verwenden.
- `POST /imports/package` (`swmap_manage_imports`, Body `{ content }`): legt die Karten der Plugin-Datei als **Entwürfe** neu an (Antwort 201 mit `maps[]`, `categories_created`, `categories_matched`, `media_relink_hint`). Alles wird vor dem Schreiben geprüft und in einer Transaktion geschrieben; eine abgelehnte Datei hinterlässt nichts (422 `swmap_import_rejected`).
- Plugin-Datei (`format: "sw-maps-package"`, `version: 1`): Kategorien (Slug), Karten mit Ansicht, Einstellungen, Layern (inkl. Stilregeln über `categorySlug`) und Standorten. Sie enthält **keine Zugangsdaten** (Anbieter-ID und Secrets fehlen, die Zielsite wählt ihre Basiskarte) und **keine Medien** (Bilder und Medien-Symbole entfallen und müssen neu verknüpft werden). Eine neuere `version` als vom Plugin unterstützt wird abgelehnt.

## Migration (M4)
- `GET /migrations` (`swmap_manage_imports`): `{ sources: [{ source, label, available, maps[] }] }` für `wp-go-maps` und `mappress`. Jede Karte enthält `id`, `title`, `features` (zu übernehmende Objekte), `skipped`, `notices` (Anzahl je Code) und `migrated_map_id` (Karte einer früheren Migration, falls sie noch existiert). Papierkorb-Karten der Quell-Plugins fehlen.
- `POST /migrations` (`swmap_manage_imports`, Body `{ source, ids }` mit 1 bis 100 Karten-IDs): legt je Quellkarte eine **Entwurfskarte** mit einem Layer an (201, `maps[]` mit `source_id`, `id` und der Zusammenfassung). Der Weg führt über das Paketformat und den Paketimport: Alle Karten entstehen in einer Transaktion oder gar nicht (422 `swmap_import_rejected` bei überschrittenen Importgrenzen, 404 für unbekannte oder gelöschte Quellkarten).
- Die Tabellen der Quell-Plugins werden nur gelesen (`$wpdb->prepare()` mit `%i` für Tabellennamen); das Quell-Plugin muss nicht aktiv sein. Das Protokoll (`swmap_migrations`, nicht automatisch geladen) speichert `quelle:id` → Karten-ID und wird bei der Deinstallation mit Datenlöschung entfernt.
- Hinweis-Codes: `invalid_geometry`, `unapproved_skipped`, `html_removed`, `text_shortened`, `link_dropped`, `icon_not_migrated`, `image_not_migrated`, `categories_not_migrated`, `shape_approximated`, `colors_merged`, `kml_not_migrated`, `unsupported_objects`. Bedeutung und Grenzen: [pages/migration.md](../pages/migration.md).

## Import (M2)
`POST /imports` (`swmap_manage_imports` plus Bearbeitungsrecht an der Karte `map_id`). Body: `map_id`, `format` (`geojson`|`gpx`|`csv`), `content` (Dateitext), `mode` (`new_layer` Standard, `append`, `upsert`, `replace`), `layer_id` (außer `new_layer`), `layer_title?`, `mapping?` (Ziel → Quellspalte; Ziele `title`, `description`, `address`, `link`, `external_id`), `options?` (CSV: `delimiter`, `decimal`, `lon_column`, `lat_column`), `dry_run?`, `skip_invalid?`, `confirm_replace?`.
- GeoJSON unterstützt `property_filter` als JSON-Text mit bis zu 20 Property-Pfaden und skalaren Vergleichswerten. Alle Bedingungen werden vor der Geometrieprüfung angewendet. Pfade akzeptieren das Präfix `properties.` und Segmente aus Buchstaben (ASCII), Ziffern, Unterstrichen oder Bindestrichen.
- `layer_title_template` erlaubt bei `new_layer` mit GeoJSON Platzhalter wie `Laternen – {lamp_type}`. Alle importierbaren Einträge müssen denselben nicht leeren Namen ergeben. `layer_title` bleibt ein wörtlicher Name.
- `dry_run` validiert und liefert den Bericht (Vorschau, Spalten, Vorschlag der Feldzuordnung, Fehler- und Warnliste) ohne zu schreiben.
- Ausführen schreibt in einer Transaktion. Ungültige Einträge lehnen den Import ab, außer `skip_invalid` ist gesetzt; `replace` verlangt `confirm_replace`. Der Upsert überschreibt nur Felder, die die Datei liefert (Bild und Symbol bleiben).
- Dateiweite Ablehnung (Größe, Anzahl Features/Koordinaten, Verschachtelung, DOCTYPE/Entities, kaputtes Format): HTTP 422, Code `swmap_import_rejected`, `data.reason` (`too_large`, `too_many_features`, `too_many_coordinates`, `too_deep`, `malformed`, `forbidden`, `unsupported`, `invalid_option`). Ungültige Filter und Namensvorlagen haben die Gründe `invalid_property_filter`, `invalid_layer_template`, `layer_title_missing_property`, `layer_title_multiple_values` oder `invalid_resolved_layer_title`. Vor der Ablehnung wird nichts geschrieben.
- Bericht: `mode`, `layer_id`, `layer_title`, `filtered_out`, `total`, `created`, `updated`, `skipped`, `error_count`, `errors[]`, `warnings[]` (je `index`, `code`, `message`, `params`; der Client übersetzt `code`), `columns`, `mapping`, `media_relink_hint`, `imported`, `preview[]`. Medien (Bilder, Symbole) werden nicht importiert und müssen neu verknüpft werden.
- Parser: GeoJSON (GeometryCollections werden zerlegt), GPX 1.0/1.1 (Wegpunkte, Routen, Tracks mit Segmenten als MultiLineString), CSV mit Kopfzeile. XML ohne Entities, DTD und Netzwerkzugriff. Limits: 5 MiB, `max_features_per_layer` Features, 200 000 Koordinaten, Tiefe 32.

## Schemas
`Map`: `id, slug, title, description, status, viewport{center[lon,lat], zoom, minZoom, maxZoom, bounds?, autoBounds}, settings{height, aspectRatio?, scrollZoom, touch, drag, fullscreen, scale, provider_id}, layer_count, feature_count, created_at, updated_at`.
`Layer`: `id, map_id, title, type, status, sort_order, visible, style, created_at, updated_at`.
`Feature`: `id, layer_id, external_id?, geometry{type, coordinates}, properties{title, description, address, image_id, link, icon}, style, updated_at`.
`Provider`: `id, type, name, public_config{urlTemplate, attribution, minZoom, maxZoom, tileSize}, secret_constant?, secret_defined(bool), enabled`.
Die TypeScript-Verträge stehen in `packages/map-contracts`; sie sind die maßgebliche Quelle.
