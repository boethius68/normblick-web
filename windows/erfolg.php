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
<meta name="color-scheme" content="light dark">
<title>Normblick Pro freigeschaltet</title>
<link rel="stylesheet" href="/assets/tokens.css?v=429413069776">
<link rel="stylesheet" href="/assets/base.css?v=4552fec622df">
<style>
  body { padding: var(--space-lg); }
  .karte { max-width: 620px; margin: var(--space-2xl) auto; background: var(--color-paper-2); border: var(--rule-hair) solid var(--color-rule); border-radius: var(--radius-card); padding: var(--space-xl); box-shadow: var(--shadow-card); }
  h1 { margin: 0 0 var(--space-sm); font-size: var(--text-2xl); color: var(--color-ink); }
  p { line-height: 1.6; color: var(--color-ink-2); }
  p + p { margin-top: var(--space-md); }
  .knopf { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 0 var(--space-lg); border-radius: var(--radius-pill); background: var(--color-accent); color: var(--color-accent-ink); text-decoration: none; font-weight: 500; border: 0; cursor: pointer; }
  .knopf:hover { background: var(--color-accent-hover); }
  .sekundaer { background: transparent; color: var(--color-ink); border: var(--rule-hair) solid var(--color-rule); margin-left: var(--space-xs); }
  .sekundaer:hover { background: var(--color-paper-3); }
  textarea { width: 100%; height: 96px; margin: var(--space-md) 0; padding: var(--space-sm); font-family: var(--font-outlier); font-size: var(--text-sm); color: var(--color-ink); border: var(--rule-hair) solid var(--color-rule); border-radius: var(--radius-well); background: var(--color-paper); box-sizing: border-box; }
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
