<?php
/**
 * Aanroepen van de FastAPI-backend vanaf deze webserver.
 * De browser praat niet meer rechtstreeks met de backend; alles loopt via api/wiki.php.
 */

require_once __DIR__ . '/config.php';

class BackendException extends RuntimeException
{
    public function __construct(string $message, private int $status = 502)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }
}

/**
 * JSON-aanroep. Gooit BackendException bij een fout.
 */
function backend(string $method, string $path, ?array $json = null, int $timeout = 30): mixed
{
    $ch = curl_init(WIKI_BACKEND . $path);
    $headers = backendHeaders(['Accept: application/json']);
    $opts = [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => $timeout,
    ];
    if ($json !== null) {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_POSTFIELDS] = json_encode($json, JSON_UNESCAPED_UNICODE);
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return backendResult($res, $code);
}

/**
 * Bestand doorsturen naar de backend (multipart, veld "file").
 */
function backendUpload(string $path, string $tmpFile, string $name, string $mime): mixed
{
    $ch = curl_init(WIKI_BACKEND . $path);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => backendHeaders(),
        CURLOPT_POSTFIELDS     => ['file' => new CURLFile($tmpFile, $mime ?: 'application/octet-stream', $name)],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 120,
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return backendResult($res, $code);
}

/**
 * Ruwe GET (voor downloads). Geeft [status, content-type, headers, body].
 */
function backendRaw(string $path): array
{
    $headers = [];
    $ch = curl_init(WIKI_BACKEND . $path);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => backendHeaders(),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers) {
            $pos = strpos($line, ':');
            if ($pos !== false) {
                $headers[strtolower(trim(substr($line, 0, $pos)))] = trim(substr($line, $pos + 1));
            }
            return strlen($line);
        },
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($res === false) {
        throw new BackendException('De backend is niet bereikbaar.', 502);
    }
    return [$code, $headers['content-type'] ?? 'application/octet-stream', $headers, $res];
}

/**
 * Headers voor elke aanvraag, met de API-sleutel als die is ingesteld (WIKI_API_KEY).
 */
function backendHeaders(array $headers = []): array
{
    if (WIKI_API_KEY !== '') {
        $headers[] = 'X-API-Key: ' . WIKI_API_KEY;
    }
    return $headers;
}

function backendResult(string|false $res, int $code): mixed
{
    if ($res === false) {
        throw new BackendException('De backend is niet bereikbaar.', 502);
    }
    $data = $res === '' ? null : json_decode($res, true);
    if ($code >= 400) {
        $detail = is_array($data) ? ($data['detail'] ?? null) : null;
        throw new BackendException(is_string($detail) ? $detail : 'Fout ' . $code . ' van de backend.', $code);
    }
    return $data;
}

/* ---------- Accounts op de server ----------
 * Wachtwoorden staan alleen in de backend (op de server), nooit in de database van deze website.
 * Nodig in de backend: POST /users (aanmaken) en PUT /users/{username}/password (wachtwoord instellen).
 */

/** Nieuw account op de server. Bestaat de gebruikersnaam daar al, dan een fout (niets overschrijven). */
function backendCreateUser(string $username, string $password, string $name = '', string $email = ''): void
{
    try {
        backend('POST', '/users', ['username' => $username, 'password' => $password, 'name' => $name, 'email' => $email], 15);
    } catch (BackendException $e) {
        // 404/405: de route POST /users bestaat nog niet, de backend is niet bijgewerkt
        $e = in_array($e->status(), [404, 405], true) ? new BackendException($e->getMessage(), 405) : $e;
        throw backendUserError($e, 'Deze gebruikersnaam bestaat al op de server. Kies een andere.');
    }
}

/**
 * Wachtwoord instellen door een beheerder (zonder het oude wachtwoord). Bestaat het account
 * nog niet op de server, dan wordt het aangemaakt.
 */
function backendSetPassword(string $username, string $password, string $name = '', string $email = ''): void
{
    try {
        backend('PUT', '/users/' . rawurlencode($username) . '/password', ['new_password' => $password], 15);
    } catch (BackendException $e) {
        if ($e->status() !== 404) {
            throw backendUserError($e, $e->getMessage());
        }
        backendCreateUser($username, $password, $name, $email);
    }
}

function backendUserError(BackendException $e, string $conflict): BackendException
{
    return match ($e->status()) {
        409     => new BackendException($conflict, 409),
        405     => new BackendException('De backend kan nog geen accounts aanmaken. Upload eerst de bijgewerkte backend (extra.py en schemas.py).', 405),
        502     => new BackendException('De server is niet bereikbaar. Het wachtwoord is niet opgeslagen; probeer het later opnieuw.', 502),
        default => $e,
    };
}

/**
 * Account op de server verwijderen (DELETE /users/{username}). Bestaat het daar niet (404), dan is dat goed.
 * Zonder deze stap blijft het wachtwoord op de server werken en maakt de volgende login de gebruiker
 * hier opnieuw aan (als Lezer).
 */
function backendDeleteUser(string $username): void
{
    try {
        backend('DELETE', '/users/' . rawurlencode($username), null, 15);
    } catch (BackendException $e) {
        if ($e->status() === 404) {
            return; // geen account op de server: niets te verwijderen
        }
        throw match ($e->status()) {
            405     => new BackendException('De backend kan nog geen accounts verwijderen. Werk de backend bij.', 405),
            502     => new BackendException('De server is niet bereikbaar. Probeer het later opnieuw.', 502),
            default => $e,
        };
    }
}

/**
 * Eén pagina ophalen, of null als hij niet bestaat.
 */
function backendPage(int $id): ?array
{
    try {
        return backend('GET', '/pages/' . $id);
    } catch (BackendException $e) {
        if ($e->status() === 404) {
            return null;
        }
        throw $e;
    }
}
