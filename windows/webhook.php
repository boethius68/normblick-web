<?php
// Empfaengt Stripe-Webhooks, signiert Offline-Lizenzschluessel lokal und speichert sie idempotent je Checkout-Session.
declare(strict_types=1);

require_once __DIR__ . '/lizenz.php';

$konfigPfad = dirname(__DIR__, 2) . '/normblick-secrets/konfig.php';
if (!is_file($konfigPfad)) {
    http_response_code(503);
    exit;
}
$konfig = require $konfigPfad;

$payload = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
if (!is_string($payload) || !pruefe_stripe_signatur($payload, $sigHeader, $konfig['stripe_webhook_secret'])) {
    http_response_code(400);
    exit('Ungueltige Signatur.');
}

$event = json_decode($payload, true);
if (!is_array($event) || empty($event['id']) || empty($event['type'])) {
    http_response_code(400);
    exit;
}

$datenOrdner = rtrim($konfig['daten_ordner'], '/');
if (!is_dir($datenOrdner)) {
    mkdir($datenOrdner, 0700, true);
}

$eventMarker = $datenOrdner . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$event['id']) . '.done';
if (is_file($eventMarker)) {
    http_response_code(200);
    exit('Bereits verarbeitet.');
}

$typ = (string)$event['type'];
$obj = $event['data']['object'] ?? [];
if (!in_array($typ, ['checkout.session.completed', 'invoice.paid'], true) || !is_array($obj)) {
    http_response_code(200);
    exit('Ignoriert.');
}

if ($typ === 'checkout.session.completed' && ($obj['payment_status'] ?? '') !== 'paid') {
    http_response_code(200);
    exit('Zahlung noch offen.');
}

$meta = is_array($obj['metadata'] ?? null) ? $obj['metadata'] : [];
$stufe = ($meta['stufe'] ?? 'pro') === 'kanzlei' ? 'kanzlei' : 'pro';
$plaetze = max(1, (int)($meta['plaetze'] ?? 1));
$inhaber = trim((string)($obj['customer_details']['name'] ?? $obj['customer_name'] ?? ''));
$email = trim((string)($obj['customer_details']['email'] ?? $obj['customer_email'] ?? ''));
$bestellId = (string)($obj['id'] ?? $event['id']);

$jetzt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$nutzdaten = [
    'v' => 1,
    'stufe' => $stufe,
    'gueltigBis' => $jetzt->modify('+365 days')->format(DateTimeInterface::ATOM),
    'gnadenfrist' => $jetzt->modify('+379 days')->format(DateTimeInterface::ATOM),
    'plaetze' => $plaetze,
    'bestellId' => $bestellId,
];
if ($inhaber !== '') {
    $nutzdaten['inhaber'] = $inhaber;
}

$privPem = file_get_contents($konfig['lizenz_privat_pem']);
if ($privPem === false) {
    http_response_code(500);
    exit('Schluessel nicht lesbar.');
}

$schluessel = erzeuge_offline_lizenz($nutzdaten, $privPem);

$sessionDatei = $datenOrdner . '/sess_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $bestellId) . '.json';
file_put_contents($sessionDatei, json_encode([
    'schluessel' => $schluessel,
    'stufe' => $stufe,
    'plaetze' => $plaetze,
    'gueltigBis' => $nutzdaten['gueltigBis'],
    'inhaber' => $inhaber,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
@chmod($sessionDatei, 0600);

if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $aktivierungsUrl = 'normblick://lizenz?schluessel=' . rawurlencode($schluessel);
    $text = "Vielen Dank fuer deinen Kauf von Normblick Pro (Windows).\n\n"
        . "1-Klick-Aktivierung auf diesem PC:\n{$aktivierungsUrl}\n\n"
        . "Oder manuell unter Normblick Pro einfuegen:\n{$schluessel}\n\n"
        . "Gueltig bis: " . substr($nutzdaten['gueltigBis'], 0, 10) . " (Plaetze: {$plaetze})\n"
        . "Bei Fragen: studio@luneq.eu\n";
    @mail(
        $email,
        'Dein Normblick-Pro-Lizenzschluessel',
        $text,
        'From: ' . $konfig['absender_email'] . "\r\nContent-Type: text/plain; charset=UTF-8"
    );
}

file_put_contents($eventMarker, date('c'), LOCK_EX);
http_response_code(200);
echo 'OK';
