<?php
/**
 * Tweestapsverificatie per e-mail: een 6-cijferige code naar het e-mailadres van de gebruiker (users.email).
 * Aan/uit per gebruiker in users.email_2fa. Aanzetten kan alleen na een code die echt is aangekomen,
 * zodat vaststaat dat het adres klopt. Verandert het e-mailadres, dan gaat e-mailverificatie uit.
 *
 * De code zelf wordt niet bewaard: alleen een hash in de sessie, 10 minuten geldig, één keer te gebruiken.
 * In het e-maillogboek (Beheer → E-mails) staat de code niet.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

const EMAIL_OTP_SECONDS = 600;   // geldig na versturen
const EMAIL_OTP_RESEND = 60;     // minimaal zo lang wachten voor een nieuwe code
const EMAIL_OTP_MAX_SENDS = 5;   // per doel per sessie, tegen volspammen van de mailbox
const EMAIL_OTP_MAX_TRIES = 5;   // foute codes, daarna is de code ongeldig

function emailOtpEnabled(string $username): bool
{
    $stmt = db()->prepare("SELECT email_2fa = 1 AND email <> '' FROM users WHERE username = ?");
    $stmt->execute([$username]);
    return (bool)$stmt->fetchColumn();
}

function emailOtpSet(string $username, bool $on): void
{
    db()->prepare('UPDATE users SET email_2fa = ? WHERE username = ?')->execute([$on ? 1 : 0, $username]);
}

function userEmail(string $username): string
{
    $stmt = db()->prepare('SELECT email FROM users WHERE username = ?');
    $stmt->execute([$username]);
    return (string)$stmt->fetchColumn();
}

/** q••••••8@gmail.com: genoeg om je adres te herkennen, niet om het te lezen. */
function emailMask(string $email): string
{
    [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
    $len = mb_strlen($local);
    $shown = $len <= 2 ? mb_substr($local, 0, 1) . '•' : mb_substr($local, 0, 1) . str_repeat('•', min($len - 2, 6)) . mb_substr($local, -1);
    return $shown . '@' . $domain;
}

/**
 * Stuurt een nieuwe code. $purpose scheidt inloggen ('login') van instellen ('setup').
 * Gooit RuntimeException met een melding voor de gebruiker als het (nog) niet kan.
 */
function emailOtpSend(string $purpose, string $username, string $email): void
{
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Er staat geen geldig e-mailadres bij je account.');
    }
    $state = $_SESSION['email_otp'][$purpose] ?? null;
    if ($state && ($state['user'] ?? '') === $username) {
        $wait = (int)$state['sent'] + EMAIL_OTP_RESEND - time();
        if ($wait > 0) {
            throw new RuntimeException('Wacht nog ' . $wait . ' seconden voordat je een nieuwe code vraagt.');
        }
        if ((int)$state['sends'] >= EMAIL_OTP_MAX_SENDS) {
            throw new RuntimeException('Te veel codes aangevraagd. Begin opnieuw.');
        }
    }

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $pretty = substr($code, 0, 3) . ' ' . substr($code, 3);
    $subject = 'Je verificatiecode: ' . $pretty;
    $body = "Hallo,\n\n"
        . "Je verificatiecode voor de bedrijfswiki is:\n\n"
        . "    " . $pretty . "\n\n"
        . "De code is 10 minuten geldig en werkt één keer.\n\n"
        . "Heb je dit niet zelf aangevraagd? Dan kent iemand anders mogelijk je wachtwoord. "
        . "Verander je wachtwoord en laat het je beheerder weten.\n";

    if (!sendMail($email, $subject, $body, 'Verificatiecode (code niet bewaard)', "Verificatiecode verstuurd. De code zelf wordt niet bewaard.\n")) {
        throw new RuntimeException('De e-mail kon niet worden verstuurd. Probeer het later opnieuw of vraag je beheerder.');
    }
    $_SESSION['email_otp'][$purpose] = [
        'user'  => $username,
        'email' => $email,
        'hash'  => hash('sha256', $code),
        'sent'  => time(),
        'sends' => (int)(($state['user'] ?? '') === $username ? $state['sends'] : 0) + 1,
        'tries' => 0,
    ];
}

/** Is er voor dit doel een code verstuurd die nog geldig is? Geeft het (gemaskeerde) adres terug, of null. */
function emailOtpSentTo(string $purpose, string $username): ?string
{
    $s = $_SESSION['email_otp'][$purpose] ?? null;
    if (!$s || $s['user'] !== $username || $s['hash'] === '' || time() - (int)$s['sent'] > EMAIL_OTP_SECONDS) {
        return null;
    }
    return emailMask($s['email']);
}

/**
 * Klopt de code? Daarna is hij gebruikt. Na te veel fouten is de code ongeldig (nieuwe aanvragen).
 * $email: de code geldt alleen voor het adres waar hij naartoe ging (anders het adres intussen gewijzigd).
 */
function emailOtpVerify(string $purpose, string $username, string $code, string $email): bool
{
    $s = &$_SESSION['email_otp'][$purpose];
    if (!is_array($s) || $s['user'] !== $username || $s['hash'] === '' || $s['email'] !== $email
        || time() - (int)$s['sent'] > EMAIL_OTP_SECONDS) {
        return false;
    }
    $code = preg_replace('/\s+/', '', $code);
    if (preg_match('/^\d{6}$/', $code) && hash_equals($s['hash'], hash('sha256', $code))) {
        unset($_SESSION['email_otp'][$purpose]);
        return true;
    }
    if (++$s['tries'] >= EMAIL_OTP_MAX_TRIES) {
        $s['hash'] = ''; // ongeldig; 'sent' en 'sends' blijven, zodat de limieten blijven gelden
    }
    return false;
}

function emailOtpForget(string $purpose): void
{
    unset($_SESSION['email_otp'][$purpose]);
}
