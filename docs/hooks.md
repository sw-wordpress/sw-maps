# PHP-API und Hooks

Hook-API-Version: 1 (`SWMaps\WordPress\Events::API_VERSION`, auch als `version` in den Daten von `swmap_import_completed`).

Stabilität: Öffentlich sind nur die hier dokumentierten Symbole. Innerhalb einer Version kommen höchstens neue Hooks, Argumente am Ende oder neue Schlüssel in Datenarrays hinzu. Entfernen, Umbenennen oder Ändern von Typen erhöht die Version und steht im Changelog; der alte Vertrag bleibt mindestens ein Minor-Release lang als veraltet erhalten. `HooksContractTest` prüft, dass Doku und Code dieselben Hooks enthalten und die Datenverträge eingehalten werden.

```php
swmap_render_map( int $map_id, array $options = array() ): string;
```
`swmap_render_map` gibt HTML zurück (leerer String, wenn die Karte nicht existiert oder nicht öffentlich ist; Entwürfe nur bei `swmap_edit_maps`). Erlaubte `$options`: `height` (CSS-Länge), `aspect_ratio`, `lazy` (bool), `click_to_load` (bool), `list` (bool).

## Hooks
| Hook | Typ | Argumente | Zeitpunkt |
|---|---|---|---|
| `swmap_map_published` | action | `int $map_id` | nach Commit, wenn Status auf `published` wechselt |
| `swmap_layer_updated` | action | `int $layer_id, int $map_id` | nach Commit |
| `swmap_import_completed` | action | `array $report` | nach Commit eines Imports (Datei, Plugin-Datei, Migration; nicht bei der Vorschau) |
| `swmap_render_options` | filter | `array $options, int $map_id` | vor dem Rendern |
| `swmap_consent_category` | filter | `string\|null $category` | WP-Consent-API-Kategorie für Kacheln (Standard `marketing`; `null` schaltet die Sperre ab) |
| `swmap_consent_api_active` | filter | `bool $active` | Ob eine Consent-Implementierung vorhanden ist (Standard: `function_exists( 'wp_has_consent' )`) |
| `swmap_simplify_min_points` | filter | `int $min_points` | Ab dieser Koordinatenzahl wird eine Linie/Fläche für die Ausgabe vereinfacht (Standard 500, `0` schaltet ab); die gespeicherte Geometrie bleibt unverändert |
| `swmap_simplify_tolerance` | filter | `float $tolerance, float\|null $zoom` | Toleranz in Grad für die Vereinfachung (Standard ≈ ein Pixel bei Zoom 14 bzw. beim Zoom der AJAX-Anfrage) |
| `swmap_resolve_host` | filter | `array\|null $addresses, string $host` | Ersetzt die DNS-Auflösung des SSRF-Schutzes (Tests, besondere DNS-Setups); `null` = Systemresolver |
| `swmap_can_edit_map` | filter | `bool $allowed, int $map_id, int $user_id` | Schränkt ein, wer eine Karte bearbeiten darf (erweitert nie) |

`$report` von `swmap_import_completed`: `version` (int), `kind` (`file`, `package` oder `migration`), `map_ids` (list<int>: Karten, die Daten erhalten haben), `layer_ids` (list<int>), `created`, `updated`, `skipped` (int: angelegte, aktualisierte und ausgelassene Objekte) und `user_id` (int, 0 bei WP-CLI ohne Benutzer).

Registrierbare Datenquellen (`swmap_register_source()`, `swmap_register_sources`) sind nicht Teil von 1.0, siehe [BACKLOG](BACKLOG.md).

Fehlerrichtlinie: Events erst nach konsistentem Commit; Exceptions in Drittanbieter-Callbacks werden protokolliert und brechen abgeschlossene Operationen nicht ab.

## Capabilities (M1-04)
| Capability | Zweck | Standardrollen bei Aktivierung |
|---|---|---|
| `swmap_edit_maps` | Karten und Features bearbeiten | Administrator, Editor |
| `swmap_publish_maps` | Karten veröffentlichen | Administrator, Editor |
| `swmap_manage_layers` | Layer verwalten | Administrator, Editor |
| `swmap_manage_imports` | Importe ausführen | Administrator |
| `swmap_manage_system` | Provider, Einstellungen, Systemstatus | Administrator (Multisite: Super Admins bestehen jede Prüfung über `is_super_admin`) |
