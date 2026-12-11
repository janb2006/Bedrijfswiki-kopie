<?php
/**
 * Verbinding met de beheerdatabase van de website (PostgreSQL, schema "beheer").
 *
 * - De tabellen maak je één keer aan met migraties/beheer.sql (handboek, stap 5.6).
 *   De website maakt of wijzigt zelf geen tabellen; de databasegebruiker web_app mag dat ook niet.
 * - Bij elke aanvraag controleert db() of de schemaversie klopt. Klopt die niet, dan krijgt de bezoeker
 *   een korte melding en staat de oorzaak in het logboek van de server (docker logs <klant>-web).
 * - De bezoeker ziet nooit adressen, gebruikersnamen of foutteksten van de database.
 */

require_once __DIR__ . '/config.php';

/** Versie van het databaseschema. Verhoog samen met een nieuwe migratie (settings.schema_version). */
const DB_SCHEMA_VERSION = '1';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!in_array('pgsql', PDO::getAvailableDrivers(), true)) {
        dbUnavailable('PHP mist de PostgreSQL-driver (pdo_pgsql). In Docker zit die in docker/Dockerfile; '
            . 'in XAMPP: zet "extension=pdo_pgsql" aan in php.ini en herstart Apache.');
    }

    $dsn = 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';application_name=bedrijfswiki-web';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        dbCheckSchema($pdo);
    } catch (PDOException $e) {
        $pdo = null;
        dbUnavailable(dbConnectProblem($e), $e);
    }
    return $pdo;
}

/**
 * Controleert of migraties/beheer.sql is uitgevoerd en de versie overeenkomt met deze code.
 */
function dbCheckSchema(PDO $pdo): void
{
    try {
        $version = $pdo->query("SELECT value FROM settings WHERE name = 'schema_version'")->fetchColumn();
    } catch (PDOException $e) {
        if (dbSqlState($e) === '42P01') { // tabel bestaat niet
            dbUnavailable('De tabellen van de website ontbreken. Voer migraties/beheer.sql uit (handboek, stap 5.6).', $e);
        }
        throw $e;
    }
    if ((string)$version !== DB_SCHEMA_VERSION) {
        dbUnavailable('De database heeft schemaversie "' . (string)$version . '", deze website verwacht versie "'
            . DB_SCHEMA_VERSION . '". Voer de ontbrekende migratie uit (map migraties/).');
    }
}

/** SQLSTATE-code van een databasefout, bijvoorbeeld 23505 (bestaat al) of 42P01 (tabel ontbreekt). */
function dbSqlState(PDOException $e): string
{
    return (string)($e->errorInfo[0] ?? $e->getCode());
}

/** Is dit een fout omdat een unieke waarde (naam, e-mail, sleutel) al bestaat? */
function dbIsDuplicate(Throwable $e): bool
{
    return $e instanceof PDOException && dbSqlState($e) === '23505';
}

/**
 * Melding voor de gebruiker bij een fout. Databasefouten worden niet getoond, want ze bevatten
 * tabel- en kolomnamen en soms ingevulde waarden; die gaan naar het logboek van de server.
 */
function dbUserMessage(Throwable $e): string
{
    if (dbIsDuplicate($e)) {
        return 'Dit bestaat al (bijvoorbeeld de gebruikersnaam of de naam). Kies een andere waarde.';
    }
    if ($e instanceof PDOException) {
        error_log('[bedrijfswiki] database: ' . $e->getMessage());
        return 'Er ging iets mis in de database. De details staan in het logboek van de server.';
    }
    return $e->getMessage();
}

/**
 * Uitleg voor de beheerder (alleen in het logboek) waarom verbinden mislukte.
 */
function dbConnectProblem(PDOException $e): string
{
    $text = $e->getMessage();
    return match (true) {
        str_contains($text, 'password authentication failed'), dbSqlState($e) === '28P01'
            => 'De database weigert de gebruikersnaam of het wachtwoord. Controleer DB_USER en DB_PASS (in Docker: web.env).',
        str_contains($text, 'does not exist'), dbSqlState($e) === '3D000'
            => 'De database of gebruiker bestaat niet. Controleer DB_NAME en DB_USER.',
        dbSqlState($e) === '42501'
            => 'De databasegebruiker mag de tabellen niet lezen. Is migraties/beheer.sql als postgres uitgevoerd, '
             . 'en is DB_USER de rol web_app (search_path beheer, gedeeld)?',
        default
            => 'Geen verbinding met PostgreSQL op ' . DB_HOST . ':' . DB_PORT . '. Draait de database, en kloppen DB_HOST en DB_PORT?',
    };
}

/**
 * Stopt de aanvraag met 503. De bezoeker krijgt een algemene melding; de oorzaak gaat naar het logboek.
 */
function dbUnavailable(string $reason, ?Throwable $e = null): never
{
    error_log('[bedrijfswiki] database: ' . $reason . ($e !== null ? ' (' . $e->getMessage() . ')' : ''));
    $message = 'De website kan de database nu niet gebruiken. Probeer het later opnieuw of neem contact op met de beheerder.';
    if (TEST_LOGIN) {
        // Alleen lokaal (TEST_LOGIN): de oorzaak meteen tonen, handig tijdens het ontwikkelen
        $message .= ' Oorzaak: ' . $reason;
    }
    http_response_code(503);
    if (str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['detail' => $message, 'reply' => $message, 'ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><meta charset="utf-8"><title>Database niet bereikbaar</title>'
            . '<p style="font-family:sans-serif;padding:2rem">' . htmlspecialchars($message) . '</p>';
    }
    exit;
}

/**
 * Zet een handleiding uit een Markdown-bestand in de database als die er nog niet is.
 * Een aangepaste versie in de database blijft staan.
 */
function dbEnsureGuide(string $slug, string $title, string $file): void
{
    if (is_file($file)) {
        db()->prepare('INSERT INTO guides (slug, title, content) VALUES (?, ?, ?) ON CONFLICT (slug) DO NOTHING')
            ->execute([$slug, $title, (string)file_get_contents($file)]);
    }
}
