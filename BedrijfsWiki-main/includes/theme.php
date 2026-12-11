<?php
/**
 * Vormgeving van de website. Een beheerder kiest het thema in Beheer → Vormgeving;
 * het geldt voor iedereen en staat in de tabel settings (name = 'theme').
 * De kleuren staan in assets/css/styles.css onder ":root[data-theme='...']".
 *
 * Welke bedrijfsstijlen kiesbaar zijn, staat in includes/config.php:
 * THEME_ALL_COMPANIES aan = alle bedrijfsstijlen (testomgeving), uit = alleen die van WIKI_CLIENT.
 */

require_once __DIR__ . '/db.php';

const THEME_DEFAULT = 'donker';

/**
 * Alle thema's. 'preview' zijn de kleuren voor het voorbeeld in Beheer.
 */
function themeAll(): array
{
    return [
        'donker' => [
            'name'        => 'Donker',
            'description' => 'Donkerblauw met JetBrains Mono. De standaardstijl.',
            'font'        => 'JetBrains+Mono:wght@400;600;700',
            'font_name'   => 'JetBrains Mono',
            'preview'     => ['bg' => '#0f1624', 'side' => '#121a28', 'surface' => '#161f2e', 'line' => '#263145', 'text' => '#d6deea', 'primary' => '#3a78d8', 'heading' => '#d6deea', 'bar' => null],
        ],
        'licht' => [
            'name'        => 'Licht',
            'description' => 'Wit en lichtgrijs met blauwe accenten. Rustig bij daglicht.',
            'font'        => 'JetBrains+Mono:wght@400;600;700',
            'font_name'   => 'JetBrains Mono',
            'preview'     => ['bg' => '#f4f6f9', 'side' => '#ffffff', 'surface' => '#ffffff', 'line' => '#dde3eb', 'text' => '#1f2937', 'primary' => '#2f6fd0', 'heading' => '#1f2937', 'bar' => null],
        ],
        'grafiet' => [
            'name'        => 'Grafiet',
            'description' => 'Neutraal donkergrijs met groene accenten.',
            'font'        => 'JetBrains+Mono:wght@400;600;700',
            'font_name'   => 'JetBrains Mono',
            'preview'     => ['bg' => '#161616', 'side' => '#1b1b1b', 'surface' => '#1f1f1f', 'line' => '#2e2e2e', 'text' => '#e4e4e4', 'primary' => '#2e9b6c', 'heading' => '#e4e4e4', 'bar' => null],
        ],
        'addit' => [
            'name'        => 'Addit',
            'description' => 'Kleuren van addit.nl: wit met blauwe koppen en oranje accent. Met het Addit-logo.',
            'font'        => 'JetBrains+Mono:wght@400;600;700',
            'font_name'   => 'JetBrains Mono',
            'company'     => 'addit',
            'logo'        => 'assets/img/logo-addit.png',
            'preview'     => ['bg' => '#f7f7f7', 'side' => '#ffffff', 'surface' => '#ffffff', 'line' => '#e1e1e1', 'text' => '#333333', 'primary' => '#0075b0', 'heading' => '#0075b0', 'bar' => null],
        ],
        'nedinsco' => [
            'name'        => 'Nedinsco',
            'description' => 'Kleuren van nedinsco.com: lichtgrijs met rode koppen en knoppen. Met het Nedinsco-logo.',
            'font'        => 'JetBrains+Mono:wght@400;600;700',
            'font_name'   => 'JetBrains Mono',
            'company'     => 'nedinsco',
            'logo'        => 'assets/img/logo-nedinsco.png',
            'preview'     => ['bg' => '#f0f0f0', 'side' => '#ffffff', 'surface' => '#ffffff', 'line' => '#e1e1e1', 'text' => '#1a1a1a', 'primary' => '#c62228', 'heading' => '#c62228', 'bar' => null],
        ],
    ];
}

/**
 * Thema's die deze wiki mag kiezen: de algemene plus de bedrijfsstijl die bij dit bedrijf hoort.
 * Geregistreerd (register.php): de huisstijl van de geregistreerde website, als we die herkennen.
 * Nog niet geregistreerd: alle huisstijlen (THEME_ALL_COMPANIES, testomgeving) of die van WIKI_CLIENT.
 */
function themeOptions(): array
{
    $stmt = db()->query("SELECT name, value FROM settings WHERE name IN ('company_name', 'company_client')");
    $company = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    // Registratie uit (REGISTRATION_ENABLED): de geregistreerde website beperkt de stijlen niet
    if (REGISTRATION_ENABLED && ($company['company_name'] ?? '') !== '') {
        $client = $company['company_client'] ?? '';
        return array_filter(themeAll(), fn ($t) => !isset($t['company']) || $t['company'] === $client);
    }
    return array_filter(themeAll(), fn ($t) => !isset($t['company']) || THEME_ALL_COMPANIES || $t['company'] === WIKI_CLIENT);
}

function themeCurrent(): string
{
    static $current = null;
    if ($current === null) {
        $stmt = db()->prepare("SELECT value FROM settings WHERE name = 'theme'");
        $stmt->execute();
        $value = (string)$stmt->fetchColumn();
        $current = isset(themeOptions()[$value]) ? $value : THEME_DEFAULT;
    }
    return $current;
}

function themeSave(string $theme): void
{
    if (!isset(themeOptions()[$theme])) {
        throw new RuntimeException('Dit thema is niet beschikbaar voor deze wiki.');
    }
    db()->prepare("INSERT INTO settings (name, value) VALUES ('theme', ?)
                   ON CONFLICT (name) DO UPDATE SET value = EXCLUDED.value")->execute([$theme]);
}

/** Cookie met de stijl die op dit apparaat is gekozen (Instellingen → Vormgeving). */
const THEME_COOKIE = 'wiki_theme';

/**
 * De stijl voor deze browser: de keuze op dit apparaat, anders de standaard uit de database.
 * Per apparaat en niet per account, omdat bij een demo iedereen op hetzelfde account inlogt.
 */
function themeEffective(): string
{
    $chosen = (string)($_COOKIE[THEME_COOKIE] ?? '');
    return isset(themeOptions()[$chosen]) ? $chosen : themeCurrent();
}

/** Logo van de stijl op dit apparaat (alleen bij bedrijfsstijlen), anders null. */
function themeLogo(): ?string
{
    return themeAll()[themeEffective()]['logo'] ?? null;
}

function themeFontUrl(string $theme): string
{
    return 'https://fonts.googleapis.com/css2?family=' . themeAll()[$theme]['font'] . '&display=swap';
}
