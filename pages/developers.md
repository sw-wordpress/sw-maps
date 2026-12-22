# Für Entwickler

- **Einbinden per PHP:** `swmap_render_map( int $map_id, array $options = array() ): string`, Optionen wie beim Shortcode ([Erste Schritte](getting-started.md#einbinden)).
- **Hooks:** Aktionen und Filter mit versionierten Datenverträgen, Versionierungsregel und Fehlerrichtlinie: [docs/hooks.md](../docs/hooks.md).
- **REST-API** `sw-maps/v1`: Routen, Rechte, Fehlercodes, Import- und Exportformate: [docs/rest-api.md](../docs/rest-api.md).
- **WP-CLI:** `wp sw-maps status | maps list | import | export`: [docs/cli.md](../docs/cli.md).
- **Datenbank:** Tabellen `{prefix}swmap_*`, Löschregeln, Migrationen: [docs/database.md](../docs/database.md).
- **Mitentwickeln:** Aufbau, Befehle und Tests: [docs/development.md](../docs/development.md); Regeln in `AGENTS.md` und `CODE-STYLE.md`.

Öffentlich und stabil ist nur, was in `docs/hooks.md` und `docs/rest-api.md` steht.

---

Open source by Stefan Warnat – free to use, free to change, better together.
