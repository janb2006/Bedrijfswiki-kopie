<?php
/**
 * Centrale instellingen.
 * Op een server zet je eigen waarden (wachtwoorden, adressen) in includes/config.local.php.
 * Dat bestand staat niet in git; kopieer includes/config.local.example.php als begin.
 * Elke instelling kan ook als omgevingsvariabele. Volgorde: config.local.php, omgevingsvariabele, standaard hieronder.
 */
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

/**
 * Leest een instelling uit een omgevingsvariabele, anders de standaardwaarde.
 */
function configEnv(string $name, string $default): string
{
    $value = getenv($name);
    return is_string($value) && $value !== '' ? $value : $default;
}

/**
 * Zet een instelling, behalve als config.local.php hem al gezet heeft.
 */
function configDefault(string $name, mixed $value): void
{
    if (!defined($name)) {
        define($name, $value);
    }
}

/**
 * WIKI_BACKEND: adres van de FastAPI-backend, gezien vanaf deze webserver
 * WIKI_CLIENT : 'addit' of 'nedinsco'
 * WIKI_API_KEY: zelfde waarde als API_KEY van de backend (docker-compose). Leeg = backend zonder sleutel.
 */
configDefault('WIKI_BACKEND', configEnv('WIKI_BACKEND', 'http://172.16.10.12:8000'));
configDefault('WIKI_CLIENT', configEnv('WIKI_CLIENT', 'addit'));
configDefault('WIKI_API_KEY', configEnv('WIKI_API_KEY', ''));

/**
 * TEST_LOGIN: mag admin / admin inloggen als de backend onbereikbaar is?
 * Standaard alleen als je de site op deze computer zelf opent (localhost). Op een server altijd false.
 */
configDefault('TEST_LOGIN', configEnv('TEST_LOGIN', '') !== ''
    ? configEnv('TEST_LOGIN', '') === '1'
    : in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1', '::1'], true));

/**
 * DEV_SKIP_2FA: knop "Sla 2FA over (development)" bij het invullen van de code (login-2fa.php).
 * Het wachtwoord moet wel kloppen. Standaard alleen op localhost, zoals TEST_LOGIN. Op een server altijd false,
 * anders is tweestapsverificatie voor iedereen te omzeilen. Forceren kan met de omgevingsvariabele DEV_SKIP_2FA=1 of 0.
 */
configDefault('DEV_SKIP_2FA', configEnv('DEV_SKIP_2FA', '') !== ''
    ? configEnv('DEV_SKIP_2FA', '') === '1'
    : in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1', '::1'], true));

/**
 * PDF-opslag voor de upload op deze webserver.
 * PDF_STORAGE_DIR: map waarin PDF's worden bewaard. Standaard <project>/storage/pdfs.
 * PDF_MAX_BYTES: maximale grootte van één PDF. Standaard zo groot als PHP toestaat
 *   (upload_max_filesize en post_max_size in php.ini, min 1 MB voor de rest van het formulier).
 *   Grotere PDF's: verhoog die twee in php.ini en herstart Apache. Of zet zelf PDF_MAX_BYTES.
 */
configDefault('PDF_STORAGE_DIR', configEnv('PDF_STORAGE_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'pdfs'));

/**
 * Waarde uit php.ini zoals "40M" in bytes. 0 = geen limiet.
 */
function phpIniBytes(string $key): int
{
    $value = trim((string)ini_get($key));
    if ($value === '' || !preg_match('/^(\d+)\s*([KMG]?)/i', $value, $m)) {
        return 0;
    }
    return (int)$m[1] * [''=> 1, 'K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper($m[2])];
}

if (!defined('PDF_MAX_BYTES')) {
    $pdfMax = getenv('PDF_MAX_BYTES');
    $limits = array_filter([phpIniBytes('upload_max_filesize'), phpIniBytes('post_max_size') - 1048576], fn ($b) => $b > 0);
    define('PDF_MAX_BYTES', (is_string($pdfMax) && ctype_digit($pdfMax) && (int)$pdfMax > 0)
        ? (int)$pdfMax
        : max(1048576, $limits ? min($limits) : 10485760));
}

/**
 * Beheerdatabase (PostgreSQL, schema beheer). De tabellen maak je één keer aan met
 * migraties/beheer.sql (handboek, stap 5.6); de website maakt zelf geen tabellen.
 * DB_USER is de rol web_app: die mag alleen gegevens lezen en schrijven.
 */
configDefault('DB_HOST', configEnv('DB_HOST', '127.0.0.1'));
configDefault('DB_PORT', (int)configEnv('DB_PORT', '5432'));
configDefault('DB_NAME', configEnv('DB_NAME', 'wiki'));
configDefault('DB_USER', configEnv('DB_USER', 'web_app'));
configDefault('DB_PASS', configEnv('DB_PASS', ''));

/**
 * Rollen en controle.
 * GOV_DEFAULT_ROLE      : rol voor een gebruiker die voor het eerst inlogt (naam uit de tabel roles).
 * GOV_ALLOW_SELF_REVIEW : mag iemand zijn eigen inhoud goedkeuren? Standaard niet (vier-ogenprincipe).
 * IMAGE_STORAGE_DIR     : map voor afbeeldingen uit de editor en uit PDF's.
 */
/**
 * PASSWORD_MIN_LENGTH: minimale lengte van een nieuw wachtwoord, in tekens. Gelijk houden aan
 * PASSWORD_MIN_LENGTH van de backend (standaard 12). De backend controleert ook zelf en weigert
 * daarnaast de gebruikersnaam en bekende zwakke wachtwoorden; die melding toont de website.
 */
configDefault('PASSWORD_MIN_LENGTH', max(8, (int)configEnv('PASSWORD_MIN_LENGTH', '12')));

/**
 * Controleert de lengte van een nieuw wachtwoord. Geeft een melding voor de gebruiker, of null als het goed is.
 */
function passwordTooShort(string $password): ?string
{
    return mb_strlen($password) < PASSWORD_MIN_LENGTH
        ? 'Kies een wachtwoord van minimaal ' . PASSWORD_MIN_LENGTH . ' tekens.'
        : null;
}

configDefault('GOV_DEFAULT_ROLE', configEnv('GOV_DEFAULT_ROLE', 'Lezer'));
configDefault('GOV_ALLOW_SELF_REVIEW', configEnv('GOV_ALLOW_SELF_REVIEW', '0') === '1');
configDefault('IMAGE_STORAGE_DIR', configEnv('IMAGE_STORAGE_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'images'));
configDefault('IMAGE_MAX_BYTES', 5242880);
configDefault('APPROVED_STORAGE_DIR', configEnv('APPROVED_STORAGE_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'approved'));

/**
 * E-mail voor de controle-workflow.
 * MAIL_TRANSPORT: 'log'  = niet versturen, alleen opslaan in storage/mail en zichtbaar in Beheer → E-mails (standaard, handig lokaal)
 *                 'smtp' = versturen via SMTP_HOST (bijv. smtp.office365.com, poort 587, SMTP_SECURE 'tls')
 *                 'mail' = PHP mail() (vereist sendmail-instellingen in php.ini)
 * APP_URL       : adres van deze website voor links in e-mails, bijv. http://wiki.bedrijf.nl.
 *                 Leeg = automatisch bepalen uit de aanvraag.
 */
configDefault('MAIL_TRANSPORT', configEnv('MAIL_TRANSPORT', 'log'));
configDefault('MAIL_FROM', configEnv('MAIL_FROM', 'wiki@localhost'));
configDefault('MAIL_FROM_NAME', configEnv('MAIL_FROM_NAME', 'Bedrijfswiki'));
configDefault('SMTP_HOST', configEnv('SMTP_HOST', ''));
configDefault('SMTP_PORT', (int)configEnv('SMTP_PORT', '587'));
configDefault('SMTP_SECURE', configEnv('SMTP_SECURE', 'tls'));
configDefault('SMTP_USER', configEnv('SMTP_USER', ''));
configDefault('SMTP_PASS', configEnv('SMTP_PASS', ''));
configDefault('MAIL_LOG_DIR', configEnv('MAIL_LOG_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'mail'));
configDefault('APP_URL', configEnv('APP_URL', ''));

/**
 * Vormgeving (Instellingen → Vormgeving, per apparaat).
 * THEME_ALL_COMPANIES: '1' = alle bedrijfsstijlen (Addit, Nedinsco) kiesbaar, handig voor de algemene testomgeving.
 *                      '0' = alleen de stijl van het eigen bedrijf (WIKI_CLIENT), zoals bij een echte bedrijfsinstallatie.
 */
configDefault('THEME_ALL_COMPANIES', configEnv('THEME_ALL_COMPANIES', '1') === '1');

/**
 * REGISTRATION_ENABLED: '1' = bedrijf registreren (register.php) en collega's uitnodigen (join.php) staan aan.
 *                       '0' = uit: iedereen logt in op deze ene database met een account dat een beheerder
 *                             aanmaakt onder Beheer → Gebruikers, en alle huisstijlen zijn kiesbaar.
 */
configDefault('REGISTRATION_ENABLED', configEnv('REGISTRATION_ENABLED', '0') === '1');

/**
 * Basisadres van de website, zonder / aan het eind.
 */
function appBaseUrl(): string
{
    if (APP_URL !== '') {
        return rtrim(APP_URL, '/');
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $path = '';
    $docRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $project = realpath(dirname(__DIR__));
    if ($docRoot !== false && $project !== false) {
        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $project = str_replace('\\', '/', $project);
        if (stripos($project, $docRoot) === 0) {
            $path = substr($project, strlen($docRoot));
        }
    }
    return ($https ? 'https' : 'http') . '://' . $host . $path;
}
