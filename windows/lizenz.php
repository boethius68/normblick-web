<?php
// Gemeinsame Funktionen fuer Normblick-Offline-Lizenzen (ECDSA P-256) und Stripe-Webhook-Signaturpruefung.
declare(strict_types=1);

function base64url_encode(string $daten): string
{
    return rtrim(strtr(base64_encode($daten), '+/', '-_'), '=');
}

/**
 * Wandelt eine ASN.1-DER-Signatur von openssl_sign (ECDSA P-256) in das 64-Byte IEEE-P1363-Format (r || s).
 */
function der_zu_p1363_p256(string $der): string
{
    $laenge = strlen($der);
    if ($laenge < 8 || ord($der[0]) !== 0x30) {
        throw new RuntimeException('Ungueltige DER-Signatur: kein SEQUENCE-Kopf.');
    }

    $pos = 1;
    $seqLen = ord($der[$pos++]);
    if ($seqLen & 0x80) {
        $anzahl = $seqLen & 0x7F;
        $pos += $anzahl;
    }

    $r = lese_der_integer_32($der, $pos);
    $s = lese_der_integer_32($der, $pos);
    return $r . $s;
}

function lese_der_integer_32(string $der, int &$pos): string
{
    if ($pos + 2 > strlen($der) || ord($der[$pos]) !== 0x02) {
        throw new RuntimeException('Ungueltige DER-Signatur: INTEGER erwartet.');
    }
    $pos++;
    $len = ord($der[$pos++]);
    if ($pos + $len > strlen($der)) {
        throw new RuntimeException('Ungueltige DER-Signatur: INTEGER abgeschnitten.');
    }
    $wert = substr($der, $pos, $len);
    $pos += $len;

    $wert = ltrim($wert, "\x00");
    if (strlen($wert) > 32) {
        throw new RuntimeException('DER-Komponente laenger als 32 Byte (kein P-256).');
    }
    return str_pad($wert, 32, "\x00", STR_PAD_LEFT);
}

/**
 * Erzeugt einen signierten NB1-Schluessel kompatibel zu Normblick.Core.OfflineLizenz.
 */
function erzeuge_offline_lizenz(array $nutzdaten, string $privPem): string
{
    $json = json_encode($nutzdaten, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $schluessel = openssl_pkey_get_private($privPem);
    if ($schluessel === false) {
        throw new RuntimeException('Privater ECDSA-Schluessel konnte nicht geladen werden.');
    }

    $derSig = '';
    if (!openssl_sign($json, $derSig, $schluessel, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('ECDSA-Signierung fehlgeschlagen.');
    }
    $p1363 = der_zu_p1363_p256($derSig);

    return 'NB1.' . base64url_encode($json) . '.' . base64url_encode($p1363);
}

/**
 * Prueft den HTTP-Header Stripe-Signature zeitkonstant gegen das Webhook-Signing-Secret.
 */
function pruefe_stripe_signatur(string $payload, string $sigHeader, string $secret, int $toleranzSek = 300, ?int $jetzt = null): bool
{
    if ($sigHeader === '' || $secret === '') {
        return false;
    }

    $zeitstempel = null;
    $signaturen = [];
    foreach (explode(',', $sigHeader) as $teil) {
        $paar = explode('=', trim($teil), 2);
        if (count($paar) !== 2) {
            continue;
        }
        if ($paar[0] === 't') {
            $zeitstempel = ctype_digit($paar[1]) ? (int)$paar[1] : null;
        } elseif ($paar[0] === 'v1') {
            $signaturen[] = $paar[1];
        }
    }

    if ($zeitstempel === null || $signaturen === []) {
        return false;
    }
    $aktuell = $jetzt ?? time();
    if (abs($aktuell - $zeitstempel) > $toleranzSek) {
        return false;
    }

    $erwartet = hash_hmac('sha256', $zeitstempel . '.' . $payload, $secret);
    foreach ($signaturen as $sig) {
        if (hash_equals($erwartet, $sig)) {
            return true;
        }
    }
    return false;
}
