<?php
/**
 * Tweestapsverificatie met een authenticator-app (Microsoft Authenticator, Google Authenticator, ...).
 * Standaard TOTP (RFC 6238): SHA-1, 6 cijfers, elke 30 seconden een nieuwe code.
 * Het geheim staat in users.totp_secret (Base32). NULL = tweestapsverificatie staat uit.
 * users.totp_last_counter onthoudt de laatst gebruikte code, zodat dezelfde code niet twee keer werkt.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/company.php';

const TOTP_DIGITS = 6;
const TOTP_PERIOD = 30;
const TOTP_WINDOW = 1;          // ook de vorige en volgende code (klok van de telefoon loopt iets voor of achter)
const TOTP_MAX_TRIES = 5;       // foute codes bij het inloggen, daarna opnieuw beginnen met het wachtwoord
const TOTP_LOGIN_SECONDS = 300; // zo lang heb je na het wachtwoord om de code in te vullen

function totpNewSecret(): string
{
    return totpBase32Encode(random_bytes(20)); // 160 bits, zoals RFC 4226 aanraadt
}

function totpBase32Encode(string $data): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($data) as $char) {
        $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function totpBase32Decode(string $secret): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = strtoupper(preg_replace('/[\s=-]/', '', $secret));
    $bits = '';
    foreach (str_split($secret) as $char) {
        $pos = strpos($alphabet, $char);
        if ($pos === false) {
            throw new InvalidArgumentException('Ongeldig Base32-geheim.');
        }
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

/** De code voor één tijdvak (counter = Unix-tijd / 30). */
function totpCode(string $secret, int $counter): string
{
    $hash = hash_hmac('sha1', pack('J', $counter), totpBase32Decode($secret), true);
    $offset = ord($hash[19]) & 0x0F;
    $value = ((ord($hash[$offset]) & 0x7F) << 24)
        | (ord($hash[$offset + 1]) << 16)
        | (ord($hash[$offset + 2]) << 8)
        | ord($hash[$offset + 3]);
    return str_pad((string)($value % (10 ** TOTP_DIGITS)), TOTP_DIGITS, '0', STR_PAD_LEFT);
}

/**
 * Klopt de code? Geeft het tijdvak terug waarbij hij hoort, of null.
 * Spaties in de code mogen (de app toont "123 456").
 */
function totpMatch(string $secret, string $code, ?int $time = null): ?int
{
    $code = preg_replace('/\s+/', '', $code);
    if (!preg_match('/^\d{' . TOTP_DIGITS . '}$/', $code)) {
        return null;
    }
    $now = intdiv($time ?? time(), TOTP_PERIOD);
    for ($i = -TOTP_WINDOW; $i <= TOTP_WINDOW; $i++) {
        if (hash_equals(totpCode($secret, $now + $i), $code)) {
            return $now + $i;
        }
    }
    return null;
}

/**
 * Controleert de code van een gebruiker en markeert hem als gebruikt.
 * Een code die al eens is gebruikt (of een oudere) wordt geweigerd, ook als twee verzoeken tegelijk komen.
 */
function totpVerifyUser(string $username, string $code): bool
{
    $stmt = db()->prepare('SELECT totp_secret FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $secret = $stmt->fetchColumn();
    if (!is_string($secret) || $secret === '') {
        return false;
    }
    $counter = totpMatch($secret, $code);
    if ($counter === null) {
        return false;
    }
    $stmt = db()->prepare(
        'UPDATE users SET totp_last_counter = ? WHERE username = ? AND (totp_last_counter IS NULL OR totp_last_counter < ?)'
    );
    $stmt->execute([$counter, $username, $counter]);
    return $stmt->rowCount() === 1;
}

function totpEnabled(string $username): bool
{
    $stmt = db()->prepare('SELECT totp_secret IS NOT NULL FROM users WHERE username = ?');
    $stmt->execute([$username]);
    return (bool)$stmt->fetchColumn();
}

function totpEnable(string $username, string $secret, int $counter): void
{
    db()->prepare('UPDATE users SET totp_secret = ?, totp_last_counter = ? WHERE username = ?')
        ->execute([$secret, $counter, $username]);
}

function totpDisable(string $username): void
{
    db()->prepare('UPDATE users SET totp_secret = NULL, totp_last_counter = NULL WHERE username = ?')
        ->execute([$username]);
}

/** Beheerder reset: app én e-mail uit (telefoon kwijt, of geen toegang meer tot de mailbox). */
function twoFactorReset(string $username): void
{
    db()->prepare('UPDATE users SET totp_secret = NULL, totp_last_counter = NULL, email_2fa = 0 WHERE username = ?')
        ->execute([$username]);
}

/** Naam waaronder het account in de app verschijnt. */
function totpIssuer(): string
{
    $company = trim(str_replace(':', '', companySetting('company_name')));
    return $company !== '' ? 'Bedrijfswiki ' . $company : 'Bedrijfswiki';
}

/** De otpauth-link die in de QR-code staat (Key URI Format, begrepen door Microsoft Authenticator). */
function totpUri(string $secret, string $account): string
{
    $issuer = totpIssuer();
    return 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($account)
        . '?' . http_build_query([
            'secret'    => $secret,
            'issuer'    => $issuer,
            'algorithm' => 'SHA1',
            'digits'    => TOTP_DIGITS,
            'period'    => TOTP_PERIOD,
        ], '', '&', PHP_QUERY_RFC3986);
}

/** Geheim in blokjes van vier, makkelijker over te typen. */
function totpFormatSecret(string $secret): string
{
    return trim(chunk_split($secret, 4, ' '));
}
