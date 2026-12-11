<?php
/**
 * Sessie-login. Wachtwoorden staan op de server: inloggen gaat via de backend (/auth/login).
 * Een oud lokaal wachtwoord (van vroeger) werkt nog, en wordt bij het inloggen naar de server verplaatst.
 * Alleen als de backend onbereikbaar is én TEST_LOGIN aan staat (lokaal) werkt ook het testaccount
 * admin / admin, en alleen zolang het bedrijf nog niet is geregistreerd (register.php).
 * Rol en afdelingen komen uit de governance-database (includes/governance.php).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/governance.php';
require_once __DIR__ . '/company.php';
require_once __DIR__ . '/totp.php';
require_once __DIR__ . '/email-otp.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

const TEST_USER = 'admin';
const TEST_PASS = 'admin';

/** Reden waarom de laatste login mislukte (voor login.php). */
$GLOBALS['loginError'] = '';

function isLoggedIn(): bool
{
    if (empty($_SESSION['user'])) {
        return false;
    }
    $user = govCurrentUser();
    if ($user === null || !$user['active']) {
        logout();
        return false;
    }
    return true;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Pagina alleen voor gebruikers met dit recht (can_edit, can_review, can_manage).
 */
function requirePermission(string $permission): array
{
    requireLogin();
    $user = govCurrentUser();
    if (empty($user[$permission])) {
        http_response_code(403);
        $pageTitle = 'Geen toegang';
        require __DIR__ . '/head.php';
        require __DIR__ . '/nav.php';
        echo '<main class="page"><section class="card"><h1 class="card-title">Geen toegang</h1>'
            . '<p>Je rol (' . e($user['role_name']) . ') heeft geen rechten voor deze pagina. Neem contact op met een beheerder.</p></section></main>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $user;
}

/**
 * Inloggen kan met gebruikersnaam of e-mailadres. Een e-mailadres wordt omgezet naar de gebruikersnaam,
 * maar alleen als precies één gebruiker dat adres heeft.
 */
function loginUsername(string $input): string
{
    if (!str_contains($input, '@')) {
        return $input;
    }
    $stmt = db()->prepare("SELECT username FROM users WHERE email = ? AND email <> ''");
    $stmt->execute([$input]);
    $names = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return count($names) === 1 ? (string)$names[0] : $input;
}

/**
 * Verplaatst een oud lokaal wachtwoord naar de server en wist het daarna hier.
 * Alleen een nieuw account op de server; bestaat de naam daar al, dan blijft alles zoals het is
 * (een beheerder kan dan in Beheer een nieuw wachtwoord instellen). Mislukt het, dan kun je gewoon inloggen.
 */
function loginMovePasswordToServer(string $username, string $password): void
{
    $user = govFindUser($username);
    try {
        backendCreateUser($username, $password, (string)($user['name'] ?? ''), (string)($user['email'] ?? ''));
    } catch (BackendException $e) {
        error_log('[bedrijfswiki] wachtwoord van ' . $username . ' niet naar de server: ' . $e->getMessage());
        return;
    }
    db()->prepare('UPDATE users SET password_hash = NULL WHERE username = ?')->execute([$username]);
    govAudit('password_moved_to_server', null, '', $username);
}

function attemptLogin(string $username, string $password): bool
{
    $username = loginUsername($username);

    // 1) Inloggen via de backend (gebruikers + wachtwoord uit de database)
    $ch = curl_init(WIKI_BACKEND . '/auth/login');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => backendHeaders(['Content-Type: application/json']),
        CURLOPT_POSTFIELDS     => json_encode(['username' => $username, 'password' => $password]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 5,
    ]);
    $res  = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res !== false && $code === 200) {
        return loginAs($username);
    }

    // 2) Oud lokaal wachtwoord (van vóór de wachtwoorden op de server stonden). Klopt het,
    //    dan gaat het nu naar de server en wordt de lokale versie gewist.
    $local = $username !== '' ? govFindUser($username) : null;
    if ($local !== null && $local['password_hash'] !== null && password_verify($password, $local['password_hash'])) {
        loginMovePasswordToServer($local['username'], $password);
        return loginAs($local['username']);
    }

    // 2b) E-mailadres dat bij meerdere accounts hoort: het account waarbij het oude lokale wachtwoord past
    if (str_contains($username, '@')) {
        $stmt = db()->prepare("SELECT username, password_hash FROM users WHERE email = ? AND email <> '' AND password_hash IS NOT NULL");
        $stmt->execute([$username]);
        $matches = array_filter($stmt->fetchAll(), fn ($u) => password_verify($password, $u['password_hash']));
        if (count($matches) === 1) {
            $match = reset($matches)['username'];
            loginMovePasswordToServer($match, $password);
            return loginAs($match);
        }
    }

    // 3) Backend niet bereikbaar: testaccount, alleen lokaal (TEST_LOGIN) en niet meer na registratie van het bedrijf
    if (TEST_LOGIN && $res === false && $username === TEST_USER && $password === TEST_PASS && !companyRegistered()) {
        loginEnsureTestAdmin();
        return loginAs($username);
    }
    return false;
}

/**
 * Alleen lokaal (TEST_LOGIN): zorgt dat het testaccount admin bestaat met de beheerdersrol.
 * Vroeger maakte de database dat account altijd aan, ook op een server; nu alleen hier.
 */
function loginEnsureTestAdmin(): void
{
    db()->prepare("INSERT INTO users (username, name, role_id)
                   SELECT CAST(? AS text), 'Beheerder (test)', r.id
                   FROM (SELECT id FROM roles WHERE can_manage = 1 ORDER BY id LIMIT 1) r
                   ON CONFLICT (username) DO NOTHING")->execute([TEST_USER]);
}

function loginAs(string $username): bool
{
    $user = govEnsureUser($username);
    if (!$user['active']) {
        $GLOBALS['loginError'] = 'Dit account is gedeactiveerd. Neem contact op met een beheerder.';
        govAudit('login_blocked', null, 'Account gedeactiveerd', $username);
        return false;
    }
    session_regenerate_id(true);
    // Tweestapsverificatie aan: het wachtwoord klopt, maar je bent pas ingelogd na de code uit de app
    // of uit je e-mail (login-2fa.php)
    if (totpEnabled($username) || emailOtpEnabled($username)) {
        emailOtpForget('login');
        unset($_SESSION['user']);
        $_SESSION['2fa_pending'] = ['user' => $username, 'since' => time(), 'tries' => 0];
        govAudit('login_password_ok', null, 'Wacht op code uit de authenticator-app', $username);
        return true;
    }
    loginFinish($username);
    return true;
}

/** Wachtwoord (en zo nodig de code uit de app) klopt: nu echt inloggen. */
function loginFinish(string $username): void
{
    session_regenerate_id(true);
    unset($_SESSION['2fa_pending']);
    emailOtpForget('login');
    $_SESSION['user'] = $username;
    govAudit('login', null, '', $username);
}

/** Gebruiker die zijn wachtwoord goed had en nog de code uit de app moet invullen, of null. */
function loginPending2fa(): ?string
{
    $p = $_SESSION['2fa_pending'] ?? null;
    if (!is_array($p) || empty($p['user'])) {
        return null;
    }
    if (time() - (int)$p['since'] > TOTP_LOGIN_SECONDS || (int)$p['tries'] >= TOTP_MAX_TRIES) {
        unset($_SESSION['2fa_pending']);
        return null;
    }
    return (string)$p['user'];
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
