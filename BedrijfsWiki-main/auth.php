<?php
/**
 * Sessie-login. Controleert eerst de backend (/auth/login).
 * Alleen als de backend onbereikbaar is werkt het testaccount admin / admin.
 */

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const TEST_USER = 'admin';
const TEST_PASS = 'admin';

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function attemptLogin(string $username, string $password): bool
{
    // 1) Inloggen via de backend (gebruikers + wachtwoord uit de database)
    $ch = curl_init(WIKI_BACKEND . '/auth/login');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode(['username' => $username, 'password' => $password]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 5,
    ]);
    $res  = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res !== false && $code === 200) {
        $_SESSION['user'] = $username;
        return true;
    }
    if ($res !== false) {
        return false; // backend bereikbaar en wijst af
    }

    // 2) Backend niet bereikbaar: testaccount
    if ($username === TEST_USER && $password === TEST_PASS) {
        $_SESSION['user'] = $username;
        return true;
    }
    return false;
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
