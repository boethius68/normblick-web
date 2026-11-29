<?php
// Zeigt dem Nutzer nach Stripe Checkout direkt den Lizenzschluessel samt 1-Klick-Link in Normblick.
declare(strict_types=1);

$konfigPfad = dirname(__DIR__, 2) . '/normblick-secrets/konfig.php';
$konfig = is_file($konfigPfad) ? require $konfigPfad : null;

$sessionId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_GET['session_id'] ?? ''));
$eintrag = null;
if ($konfig && $sessionId !== '') {
    $datei = rtrim($konfig['daten_ordner'], '/') . '/sess_' . $sessionId . '.json';
    if (is_file($datei)) {
        $eintrag = json_decode((string)file_get_contents($datei), true);
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Normblick Pro freigeschaltet</title>
<style>
  body { margin: 0; font-family: "Segoe UI", system-ui, sans-serif; background: #F2EDE7; color: #29241F; }
  .karte { max-width: 600px; margin: 56px auto; background: #FFFDFB; border: 1px solid #DAD5CE; border-radius: 16px; padding: 32px; box-shadow: 0 12px 28px rgba(31,25,18,.08); }
  h1 { margin: 0 0 8px; font-size: 24px; color: #1F1C1C; }
  p { line-height: 1.55; color: #5C544D; }
  .knopf { display: inline-block; padding: 11px 18px; border-radius: 9px; background: #B3262B; color: #fff; text-decoration: none; font-weight: 600; border: 0; cursor: pointer; }
  .sekundaer { background: #F7F4EF; color: #29241F; border: 1px solid #DAD5CE; margin-left: 8px; }
  textarea { width: 100%; height: 92px; margin: 14px 0; padding: 10px; font-family: Consolas, monospace; font-size: 12px; border: 1px solid #DAD5CE; border-radius: 9px; background: #F7F4EF; box-sizing: border-box; }
</style>
</head>
<body>
<div class="karte">
  <?php if (is_array($eintrag) && !empty($eintrag['schluessel'])):
      $schluessel = (string)$eintrag['schluessel'];
      $url = 'normblick://lizenz?schluessel=' . rawurlencode($schluessel);
  ?>
    <h1>Vielen Dank – dein Lizenzschlüssel ist bereit</h1>
    <p>Du kannst Normblick Pro direkt mit einem Klick aktivieren oder den Schlüssel manuell im Fenster <strong>Normblick Pro</strong> einfügen.</p>
    <p>
      <a class="knopf" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>">Direkt in Normblick aktivieren</a>
      <button class="knopf sekundaer" type="button" onclick="navigator.clipboard.writeText(document.getElementById('key').value)">Schlüssel kopieren</button>
    </p>
    <textarea id="key" readonly><?= htmlspecialchars($schluessel, ENT_QUOTES, 'UTF-8') ?></textarea>
    <p style="font-size:12.5px">Du erhältst denselben Schlüssel zusätzlich per E-Mail (gültig bis <?= htmlspecialchars(substr((string)$eintrag['gueltigBis'], 0, 10), ENT_QUOTES, 'UTF-8') ?>).</p>
  <?php else: ?>
    <h1>Zahlung wird noch bestätigt…</h1>
    <p>Falls dein Lizenzschlüssel noch nicht sichtbar ist, lade diese Seite in ein paar Sekunden neu oder prüfe dein E-Mail-Postfach.</p>
    <p><button class="knopf" type="button" onclick="location.reload()">Erneut prüfen</button></p>
  <?php endif; ?>
</div>
</body>
</html>
