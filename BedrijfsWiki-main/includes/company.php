<?php
/**
 * Registratie van het bedrijf. Elk bedrijf draait de website lokaal met een eigen database.
 * De wizard op register.php maakt een beheerdersaccount aan, bewaart naam en website van het
 * bedrijf en kiest de vormgeving. Dit kan altijd opnieuw: dan worden bedrijfsgegevens en stijl
 * vervangen en komt er een beheerder bij; bestaande gebruikers en documenten blijven staan.
 * De gegevens staan in de tabel settings (company_name, company_website, company_client).
 */

require_once __DIR__ . '/governance.php';
require_once __DIR__ . '/theme.php';

/** Websites die we herkennen: bij deze bedrijven hoort een eigen huisstijl (zie includes/theme.php). */
const COMPANY_KNOWN = [
    'addit'    => ['name' => 'Addit', 'hosts' => ['addit.nl', 'addit.com', 'addit.de']],
    'nedinsco' => ['name' => 'Nedinsco', 'hosts' => ['nedinsco.com', 'nedinsco.nl']],
];

function companySetting(string $name): string
{
    $stmt = db()->prepare('SELECT value FROM settings WHERE name = ?');
    $stmt->execute([$name]);
    return (string)$stmt->fetchColumn();
}

function companyRegistered(): bool
{
    return companySetting('company_name') !== '';
}

/**
 * Herkent Addit of Nedinsco aan de website (ook www., subdomeinen en zonder https://).
 * Geeft de sleutel ('addit' of 'nedinsco') of null.
 */
function companyDetect(string $website): ?string
{
    $host = companyHost($website);
    foreach (COMPANY_KNOWN as $key => $known) {
        foreach ($known['hosts'] as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return $key;
            }
        }
    }
    return null;
}

function companyHost(string $website): string
{
    $website = trim($website);
    if ($website !== '' && !preg_match('#^https?://#i', $website)) {
        $website = 'https://' . $website;
    }
    return strtolower((string)parse_url($website, PHP_URL_HOST));
}

/**
 * Thema's die je tijdens de registratie kunt kiezen: de algemene, plus de huisstijl als de website
 * van een bekend bedrijf is.
 */
function companyThemeChoices(?string $client): array
{
    return array_filter(themeAll(), fn ($t) => !isset($t['company']) || $t['company'] === $client);
}

/**
 * Controleert de gegevens uit de wizard en registreert het bedrijf.
 * Gooit RuntimeException met een melding voor de gebruiker en de stap waar het fout zit.
 *
 * @return string gebruikersnaam van de nieuwe beheerder
 */
function companyRegister(array $in): string
{
    $name = trim((string)($in['company_name'] ?? ''));
    $website = trim((string)($in['website'] ?? ''));
    $adminName = mb_substr(trim((string)($in['admin_name'] ?? '')), 0, 150);
    $username = trim((string)($in['username'] ?? ''));
    $email = trim((string)($in['email'] ?? ''));
    $password = (string)($in['password'] ?? '');
    $theme = (string)($in['theme'] ?? '');

    $fail = fn (string $message, int $step) => throw new CompanyException($message, $step);

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $fail('Vul de naam van je bedrijf in (2 tot 100 tekens).', 2);
    }
    if ($website === '' || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', companyHost($website))) {
        $fail('Vul een geldige website in, bijvoorbeeld www.jouwbedrijf.nl.', 2);
    }
    if (!preg_match('/^[A-Za-z0-9._@\-]{2,100}$/', $username)) {
        $fail('Gebruikersnaam: 2 tot 100 tekens, alleen letters, cijfers en . _ @ -', 3);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fail('Vul een geldig e-mailadres in.', 3);
    }
    if (($tooShort = passwordTooShort($password)) !== null) {
        $fail($tooShort, 3);
    }
    if ($password !== (string)($in['password_repeat'] ?? '')) {
        $fail('De wachtwoorden zijn niet hetzelfde.', 3);
    }
    $client = companyDetect($website);
    if (!isset(companyThemeChoices($client)[$theme])) {
        $fail('Kies een stijl voor de website.', 4);
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $previous = (string)$pdo->query("SELECT value FROM settings WHERE name = 'company_name' FOR UPDATE")->fetchColumn();
        $existing = govFindUser($username);
        if ($existing !== null && $existing['password_hash'] !== null) {
            $fail('Deze gebruikersnaam bestaat al. Kies een andere.', 3);
        }
        // Eén e-mailadres per account, anders werkt inloggen met e-mail niet eenduidig
        $taken = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND username <> ?');
        $taken->execute([$email, $existing['username'] ?? $username]);
        if ((int)$taken->fetchColumn() > 0) {
            $fail('Dit e-mailadres hoort al bij een ander account. Gebruik een ander e-mailadres.', 3);
        }

        $roleId = (int)$pdo->query('SELECT id FROM roles WHERE can_manage = 1 ORDER BY can_view_all DESC, id LIMIT 1')->fetchColumn();
        if ($roleId === 0) {
            $fail('Er is geen beheerdersrol gevonden in de database.', 3);
        }
        // Het wachtwoord staat alleen op de server: daar een nieuw account (bestaat de naam al, dan stoppen we)
        try {
            backendCreateUser($username, $password, $adminName, $email);
        } catch (BackendException $e) {
            $fail($e->getMessage(), 3);
        }
        if ($existing === null) {
            $pdo->prepare('INSERT INTO users (username, name, email, role_id, active) VALUES (?, ?, ?, ?, 1)')
                ->execute([$username, $adminName, $email, $roleId]);
        } else {
            $pdo->prepare('UPDATE users SET name = ?, email = ?, role_id = ?, password_hash = NULL, active = 1 WHERE username = ?')
                ->execute([$adminName, $email, $roleId, $existing['username']]);
            $username = $existing['username'];
        }

        $save = $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?)
                               ON CONFLICT (name) DO UPDATE SET value = EXCLUDED.value');
        $save->execute(['company_name', mb_substr($name, 0, 100)]);
        $save->execute(['company_website', mb_substr($website, 0, 255)]);
        $save->execute(['company_client', $client ?? '']);
        $save->execute(['company_registered_at', date('Y-m-d H:i:s')]);
        $save->execute(['theme', $theme]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    govAudit('company_registered', null, $name . ' (' . companyHost($website) . '), stijl ' . $theme
        . ($previous !== '' ? ', vervangt ' . $previous : ''), $username);
    return $username;
}

class CompanyException extends RuntimeException
{
    public function __construct(string $message, private int $step)
    {
        parent::__construct($message);
    }

    public function step(): int
    {
        return $this->step;
    }
}
