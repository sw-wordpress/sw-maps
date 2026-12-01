# Betrieb der verifizierten GitHub-Updates

Die GitHub-Updateversorgung steht erst nach Einrichtung des Vertrauensankers und der geschützten Release-Umgebung sowie Veröffentlichung eines vollständigen signierten Releases zur Verfügung. Der Quellstand enthält den öffentlichen Schlüsselring für SW Maps.

1. Richte auf dem Release-Rechner einen eigenen Ed25519-Schlüssel für SW Maps ein. GitHub Actions benötigt `SW_PLUGIN_RELEASE_SIGNING_KEY` als Environment-Secret (Base64-kodierter 64-Byte-Sodium-Secret-Key) und `SW_PLUGIN_RELEASE_KEY_ID` als Environment-Variable. WordPress erhält ausschließlich den öffentlichen Schlüssel.
2. Hinterlege den öffentlichen Schlüssel in `packages/wordpress/src/Update/Config/trusted-keys.php`. Ein Betreiber kann alternativ die lokale Array-Konstante `SWMAPS_RELEASE_PUBLIC_KEYS` in `wp-config.php` setzen. Diese Konstante ersetzt den ausgelieferten Schlüsselring. Verteile den Schlüssel an bestehende Installationen über einen kontrollierten manuellen ZIP-Upload oder die lokale Konfiguration. Das erste angebotene Update kann seinen eigenen Schlüssel nicht legitimieren.
3. Richte vor dem Release die geschützte GitHub-Umgebung `plugin-releases` ein. Begrenze Deployments auf geschützte Release-Tags, verlange Freigaben und schütze die Release-Tags per Repository-Regelsatz. Aktiviere unveränderliche Releases, soweit im Repository verfügbar.

## Copy & Paste: Schlüssel für SW Maps einrichten

Diese Befehle sind für Bash/Zsh auf dem lokalen Entwicklungs-/Release-Rechner mit PHP und Sodium gedacht, nicht für den produktiven WordPress-Webserver. Der Checkout liegt hier unter `/var/www/html/wordpress_dev/wp-content/plugins/sw-maps`. Private Dateien landen ausschließlich unter `$HOME/.local/share/sw-maps-release-keys`, außerhalb dieses Checkouts und Webroots. Diesen Ordner separat verschlüsselt sichern; er gehört nicht in Git, Release-ZIPs oder öffentlich synchronisierte Ordner. Die Befehle wurden isoliert mit Wegwerfschlüsseln und einem GitHub-CLI-Testdouble geprüft.

**1. Einmalig Schlüssel erzeugen.** Der Block verweigert einen bereits vorhandenen Schlüsselordner, damit ein erneutes Einfügen keinen bestehenden Schlüssel ersetzt. Der Block leitet die öffentliche Key-ID aus dem neu erzeugten Public Key ab. Für einen späteren Schlüsselwechsel einen neuen Ablageordner verwenden.

```bash
(
  set -eu
  umask 077
  export SWMAPS_RELEASE_KEYS_DIR="$HOME/.local/share/sw-maps-release-keys"
  php <<'PHP'
<?php
declare(strict_types=1);
if (!function_exists('sodium_crypto_sign_keypair')) {
    throw new RuntimeException('PHP-Sodium fehlt.');
}
$dir = getenv('SWMAPS_RELEASE_KEYS_DIR');
if (!$dir || file_exists($dir) || is_link($dir)) {
    throw new RuntimeException('Schlüsselordner existiert bereits oder Pfad fehlt. Keine Dateien verändert.');
}
if (!mkdir($dir, 0700, true)) {
    throw new RuntimeException('Schlüsselordner konnte nicht angelegt werden.');
}
$pair = sodium_crypto_sign_keypair();
$secret = sodium_crypto_sign_secretkey($pair);
$public = sodium_crypto_sign_publickey($pair);
$id = 'sw-maps-release-' . substr(hash('sha256', $public), 0, 24);
$files = [
    'signing-key.base64' => base64_encode($secret) . "\n",
    'public-keys.php' => "<?php\nreturn " . var_export([$id => base64_encode($public)], true) . ";\n",
    'key-id.txt' => $id . "\n",
];
foreach ($files as $name => $contents) {
    $handle = fopen($dir . '/' . $name, 'x');
    if (!$handle || fwrite($handle, $contents) !== strlen($contents)) {
        throw new RuntimeException('Schlüsseldatei konnte nicht vollständig geschrieben werden.');
    }
    fclose($handle);
}
sodium_memzero($secret);
sodium_memzero($pair);
echo "Schlüsseldateien erzeugt; privater Schlüssel wurde nicht ausgegeben.\n";
PHP
)
```

**2. Nur den öffentlichen Schlüssel ins Plugin übernehmen.** Dieser Block erhält bereits vorhandene öffentliche Schlüssel und lehnt eine abweichende Belegung derselben Key-ID ab. Dafür werden keine privaten Schlüssel in eine Umgebungsvariable oder nach WordPress kopiert.

```bash
(
  set -eu
  export SWMAPS_PLUGIN_DIR='/var/www/html/wordpress_dev/wp-content/plugins/sw-maps'
  export SWMAPS_RELEASE_KEYS_DIR="$HOME/.local/share/sw-maps-release-keys"
  php <<'PHP'
<?php
declare(strict_types=1);
$target = getenv('SWMAPS_PLUGIN_DIR') . '/packages/wordpress/src/Update/Config/trusted-keys.php';
$existing = require $target;
$incoming = require getenv('SWMAPS_RELEASE_KEYS_DIR') . '/public-keys.php';
if (!is_array($existing) || !is_array($incoming) || count($incoming) !== 1) {
    throw new RuntimeException('Ungültiger öffentlicher Schlüsselring.');
}
foreach ($incoming as $id => $key) {
    $decoded = is_string($key) ? base64_decode($key, true) : false;
    if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', (string) $id) || !is_string($decoded) || strlen($decoded) !== 32
        || (array_key_exists($id, $existing) && $existing[$id] !== $key)) {
        throw new RuntimeException('Ungültiger öffentlicher Schlüssel oder widersprüchliche Key-ID.');
    }
    $existing[$id] = $key;
}
$contents = "<?php\n/**\n * Public Ed25519 verification keys.\n *\n * @package sw-maps\n */\n\ndeclare(strict_types=1);\n\nreturn array(\n";
foreach ($existing as $id => $key) {
    $contents .= "\t" . var_export($id, true) . ' => ' . var_export($key, true) . ",\n";
}
$contents .= ");\n";
if (file_put_contents($target, $contents, LOCK_EX) !== strlen($contents)) {
    throw new RuntimeException('Öffentlicher Schlüsselring konnte nicht geschrieben werden.');
}
echo "Öffentlicher Schlüsselring aktualisiert.\n";
PHP
  php -l "$SWMAPS_PLUGIN_DIR/packages/wordpress/src/Update/Config/trusted-keys.php"
  git -C "$SWMAPS_PLUGIN_DIR" diff -- packages/wordpress/src/Update/Config/trusted-keys.php
)
```

Die angezeigte Änderung an `packages/wordpress/src/Update/Config/trusted-keys.php` enthält ausschließlich den öffentlichen Schlüssel. Diese Datei nach Review regulär committen. Bestehende Installationen benötigen sie einmal über einen vertrauenswürdigen manuellen Upload oder eine lokale Konfiguration; erst dann können sie signierte Folgeupdates akzeptieren.

**3. GitHub vorbereiten und Secret hinterlegen.** Zuerst in den [Repository-Environments](https://github.com/sw-wordpress/sw-maps/settings/environments) die Umgebung `plugin-releases` anlegen und Freigaben sowie erlaubte Release-Tags passend zum Workflow absichern. Erst danach folgenden Block mit einem für dieses Repository berechtigten GitHub-CLI-Konto ausführen. `gh auth status` prüft die Anmeldung; falls nötig zuvor `gh auth login` ausführen.

```bash
(
  set -eu
  SWMAPS_RELEASE_KEYS_DIR="$HOME/.local/share/sw-maps-release-keys"
  gh auth status
  gh secret set SW_PLUGIN_RELEASE_SIGNING_KEY \
    --repo sw-wordpress/sw-maps --env plugin-releases \
    < "$SWMAPS_RELEASE_KEYS_DIR/signing-key.base64"
  gh variable set SW_PLUGIN_RELEASE_KEY_ID \
    --repo sw-wordpress/sw-maps --env plugin-releases \
    --body "$(cat "$SWMAPS_RELEASE_KEYS_DIR/key-id.txt")"
  gh secret list --repo sw-wordpress/sw-maps --env plugin-releases
  gh variable list --repo sw-wordpress/sw-maps --env plugin-releases
)
```

Der private Schlüssel wird über Standardeingabe an GitHub übergeben und erscheint weder im Befehlsargument noch in der Terminalausgabe. Die Listen zeigen Secret-Namen beziehungsweise öffentliche Variablen. Referenzen: [GitHub CLI: Secret setzen](https://cli.github.com/manual/gh_secret_set), [Variable setzen](https://cli.github.com/manual/gh_variable_set), [PHP: Ed25519-Schlüsselpaar erzeugen](https://www.php.net/manual/en/function.sodium-crypto-sign-keypair.php).

Ein erneutes Setzen des Secrets ersetzt den GitHub-Wert. Deshalb vor Ausführung sicherstellen, dass dieser lokale Schlüssel zum gewünschten öffentlichen Schlüsselring passt; bei Rotation den Ablauf weiter unten verwenden. Die Befehle erzeugen keinen Release-Tag und veröffentlichen kein ZIP. Der eingerichtete Tag-Workflow übernimmt später Build, Signierung und Veröffentlichung.

## Release erstellen

Aus einem geprüften, sauberen Checkout baut `make release VERSION=1.2.3` das ZIP, aktualisiert bei Bedarf den Plugin-Header und die Versionskonstante und legt Commit und annotierten Tag lokal an. Sende den Commit und Tag nach Review an GitHub. Eine Veröffentlichung durch manuelles Anhängen des lokalen ZIPs würde den Signierablauf umgehen.

Der Tag-Workflow prüft Repository-ID und Version, ergänzt seinen öffentlichen Schlüssel im vorhandenen Ring und verifiziert den ZIP-Inhalt. Danach lädt er das ZIP in einen neuen Draft, liest die tatsächlich vergebene Asset-ID und signiert Manifest und Paketbindung. Erst mit hochgeladenem Manifest und gültiger Signatur wird der Draft veröffentlicht. Fehlende oder ungültige Signierdaten stoppen den Ablauf. Existierende Releases werden nicht überschrieben. Nach einem unterbrochenen Upload prüft der Betreiber den verbliebenen Draft, bevor er ihn entfernt und den Workflow erneut startet. Releases alter Tags behalten ihren damaligen Workflow.

Die Testsuiten laufen in GitHub Actions auf Pull Requests. Die WordPress-Suiten teilen eine Wegwerf-Datenbank und laufen sequenziell. Der Release-Workflow validiert die Artefakte und signiert sie. Der [technische Überblick](GITHUB-UPDATES.md) beschreibt Sperrfristen, Installationsgrenzen und Fehlerverhalten.

## Rotation und WordPress.org

Veröffentliche zuerst ein mit dem bisherigen Schlüssel signiertes Übergangsrelease, das den bisherigen und den neuen öffentlichen Schlüssel enthält. Verteile an Installationen mit `SWMAPS_RELEASE_PUBLIC_KEYS` beide Schlüssel per lokaler Konfiguration. Wechsle erst danach Environment-Secret und Key-ID. Installationen, die den Übergang verpasst haben, brauchen erneut eine kontrollierte Schlüsselverteilung. Bei kompromittiertem Schlüssel nutze einen bereits vertrauenswürdigen separaten Verteilweg.

Für WordPress.org entferne den GitHub-Provider, das Prüfsystem, die GitHub-spezifischen Skripte und den `Update URI`-Header aus dem Store-Build. Eine letzte mit dem bisherigen Schlüssel signierte Übergangsversion bereinigt beim ersten berechtigten Admin-Besuch die eigenen GitHub-Angebote, Optionen und Auto-Update-Auswahlen und übergibt die Updatequelle an WordPress.org. Die Umstellung muss mit der WordPress.org-Veröffentlichung koordiniert werden.

## Verifikation

- `composer check` mit PHPStan Level 8 und 270 Unit-/Integrationstests. Isolierte WordPress-Suiten mit je 217 Fällen, davon 6 Überspringungen auf Einzelsite und 2 auf Multisite. Beide Läufe enthalten je 106 Update-Fälle mit simuliertem HTTP und echten nativen Einzel-, AJAX- und Sammelaktualisierungen im Testverzeichnis.
- Zeilenabdeckung PHP 94,22 %. JavaScript/TypeScript erreicht 93,22 % in Map Contracts, 98,82 % im Renderer und 91,71 % in der Admin-Suite einschließlich des Skripts für die Pluginzeile.
- Das Release-ZIP bestand 46 Playwright-Prüfungen im isolierten Docker-WordPress ohne Retries. Der optionale Benchmark wurde übersprungen. Drei weitere Playwright-Mocktests waren erfolgreich.
- `make release VERSION=1.2.3` erzeugte in einem Wegwerf-Checkout ZIP und annotierten Tag und lehnte eine erneute Verwendung des Tags ab. Die echten ZIPs für 0.1.0 und 1.2.3 wurden mit Wegwerfschlüsseln signiert und mit dem Laufzeitprüfer verifiziert. Der Signierer brach ohne Environment-Secret vor Ausgabe der Signaturdateien ab.
