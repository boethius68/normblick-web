<?php
// Leitet von normblick.luneq.eu/windows/pro oder /windows/kanzlei?plaetze=N direkt zu Stripe Checkout weiter.
declare(strict_types=1);

$konfigPfad = dirname(__DIR__, 2) . '/normblick-secrets/konfig.php';
if (!is_file($konfigPfad)) {
    http_response_code(503);
    exit('Konfiguration nicht hinterlegt.');
}
$konfig = require $konfigPfad;

$typ = ($_GET['typ'] ?? 'pro') === 'kanzlei' ? 'kanzlei' : 'pro';
$plaetze = $typ === 'kanzlei'
    ? max(3, min(100, (int)($_GET['plaetze'] ?? 5)))
    : 1;
$preisId = $typ === 'kanzlei' ? (string)($konfig['stripe_preis_kanzlei'] ?? '') : (string)($konfig['stripe_preis_pro'] ?? '');
if ($preisId === '' || str_starts_with($preisId, 'price_KANZLEI_') || str_starts_with($preisId, 'price_PRO_')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($typ === 'kanzlei'
        ? 'Kanzleilizenzen sind derzeit direkt ueber studio@luneq.eu erhaeltlich.'
        : 'Checkout ist derzeit noch nicht konfiguriert.');
}

$basis = rtrim($konfig['basis_url'], '/');
$felder = [
    'mode' => 'subscription',
    'locale' => 'de',
    'line_items[0][price]' => $preisId,
    'line_items[0][quantity]' => (string)$plaetze,
    'allow_promotion_codes' => 'true',
    'success_url' => $basis . '/windows/erfolg?session_id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $basis . '/#pro',
    'metadata[produkt]' => 'normblick-windows',
    'metadata[stufe]' => $typ,
    'metadata[plaetze]' => (string)$plaetze,
];
if (!empty($konfig['stripe_automatic_tax'])) {
    $felder['automatic_tax[enabled]'] = 'true';
}

if ($typ === 'kanzlei') {
    $felder['billing_address_collection'] = 'required';
    $felder['tax_id_collection[enabled]'] = 'true';
}

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($felder),
    CURLOPT_USERPWD => $konfig['stripe_secret_key'] . ':',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
]);

$antwortRoh = curl_exec($ch);
$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$daten = is_string($antwortRoh) ? json_decode($antwortRoh, true) : null;
if ($status < 200 || $status >= 300 || !is_array($daten) || empty($daten['url'])) {
    http_response_code(502);
    exit('Stripe Checkout konnte nicht gestartet werden.');
}

header('Cache-Control: no-store');
header('Location: ' . $daten['url'], true, 303);
