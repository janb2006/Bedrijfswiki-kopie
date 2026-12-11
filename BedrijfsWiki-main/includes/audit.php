<?php
/**
 * Logboek voor beheerders: leesbare namen voor acties, filteren, bladeren en exporteren.
 * Regels worden geschreven met govAudit() in includes/governance.php.
 */

require_once __DIR__ . '/governance.php';

const AUDIT_PER_PAGE = 50;

/** Acties die opvallen in het logboek (oranje regel en filter "Alleen waarschuwingen"). */
const AUDIT_WARNINGS = ['chat_blocked', 'dlp_blocked', 'dlp_acknowledged', 'login_blocked'];

/**
 * Alle bekende acties: code => [leesbare naam, categorie].
 */
function auditActions(): array
{
    return [
        'login'                    => ['Ingelogd', 'Inloggen'],
        'login_blocked'            => ['Inloggen geweigerd', 'Inloggen'],
        'password_changed'         => ['Wachtwoord gewijzigd', 'Inloggen'],
        'page_created'             => ['Document aangemaakt', 'Documenten'],
        'page_updated'             => ['Document gewijzigd', 'Documenten'],
        'page_deleted'             => ['Document verwijderd', 'Documenten'],
        'page_viewed'              => ['Document bekeken', 'Documenten'],
        'file_uploaded'            => ['Bestand geüpload', 'Documenten'],
        'review_requested'         => ['Ter controle aangeboden', 'Controle'],
        'review_approved'          => ['Goedgekeurd', 'Controle'],
        'review_rejected'          => ['Afgekeurd', 'Controle'],
        'published_without_review' => ['Gepubliceerd zonder controle', 'Controle'],
        'dlp_blocked'              => ['Opslaan tegengehouden (DLP)', 'Beveiliging'],
        'dlp_acknowledged'         => ['Gevoelige gegevens bevestigd', 'Beveiliging'],
        'chat_blocked'             => ['AI-antwoord tegengehouden', 'Beveiliging'],
        'user_created'             => ['Gebruiker automatisch aangemaakt', 'Beheer'],
        'admin_user_added'         => ['Gebruiker toegevoegd', 'Beheer'],
        'admin_user_saved'         => ['Gebruiker gewijzigd', 'Beheer'],
        'admin_user_deleted'       => ['Gebruiker verwijderd', 'Beheer'],
        'admin_dept_add'           => ['Afdeling toegevoegd', 'Beheer'],
        'admin_dept_save'          => ['Afdeling gewijzigd', 'Beheer'],
        'admin_dept_deleted'       => ['Afdeling verwijderd', 'Beheer'],
        'admin_role_add'           => ['Rol toegevoegd', 'Beheer'],
        'admin_role_save'          => ['Rol gewijzigd', 'Beheer'],
        'admin_role_deleted'       => ['Rol verwijderd', 'Beheer'],
        'admin_theme_saved'        => ['Vormgeving gewijzigd', 'Beheer'],
        'company_registered'       => ['Bedrijf geregistreerd', 'Beheer'],
        'invite_created'           => ['Uitnodiging gemaakt', 'Beheer'],
        'invite_revoked'           => ['Uitnodiging ingetrokken', 'Beheer'],
        'invite_used'              => ['Account aangemaakt via uitnodiging', 'Beheer'],
        'password_moved_to_server' => ['Wachtwoord naar de server verplaatst', 'Inloggen'],
        'audit_exported'           => ['Logboek geëxporteerd', 'Beheer'],
    ];
}

function auditLabel(string $action): string
{
    return auditActions()[$action][0] ?? $action;
}

/**
 * Filters uit de URL, opgeschoond. Ongeldige waarden worden genegeerd.
 */
function auditFilters(array $in): array
{
    // Alleen bestaande datums (geen 2026-02-31): PostgreSQL weigert die, MySQL gaf stil niets terug
    $date = fn ($v) => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])
        ? (string)$v : '';
    $action = (string)($in['action'] ?? '');
    $categories = array_unique(array_column(auditActions(), 1));
    $isCategory = str_starts_with($action, 'cat:') && in_array(substr($action, 4), $categories, true);
    if (!isset(auditActions()[$action]) && !$isCategory) {
        $action = '';
    }
    return [
        'q'        => mb_substr(trim((string)($in['q'] ?? '')), 0, 100),
        'user'     => mb_substr(trim((string)($in['user'] ?? '')), 0, 100),
        'action'   => $action,
        'page'     => ctype_digit((string)($in['page'] ?? '')) ? (int)$in['page'] : null,
        'from'     => $date($in['from'] ?? ''),
        'to'       => $date($in['to'] ?? ''),
        'warnings' => !empty($in['warnings']),
    ];
}

function auditHasFilters(array $f): bool
{
    return $f['q'] !== '' || $f['user'] !== '' || $f['action'] !== '' || $f['page'] !== null
        || $f['from'] !== '' || $f['to'] !== '' || $f['warnings'];
}

/**
 * @return array{0: string, 1: array} WHERE-deel en parameters
 */
function auditWhere(array $f): array
{
    $where = [];
    $params = [];
    if ($f['q'] !== '') {
        $where[] = '(a.detail ILIKE ? OR a.username ILIKE ? OR a.action ILIKE ?)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($params, $like, $like, $like);
    }
    if ($f['user'] !== '') {
        $where[] = 'a.username = ?';
        $params[] = $f['user'];
    }
    if (str_starts_with($f['action'], 'cat:')) {
        $codes = array_keys(array_filter(auditActions(), fn ($a) => $a[1] === substr($f['action'], 4)));
        $where[] = 'a.action IN (' . implode(',', array_fill(0, count($codes), '?')) . ')';
        array_push($params, ...$codes);
    } elseif ($f['action'] !== '') {
        $where[] = 'a.action = ?';
        $params[] = $f['action'];
    }
    if ($f['page'] !== null) {
        $where[] = 'a.page_id = ?';
        $params[] = $f['page'];
    }
    if ($f['from'] !== '') {
        $where[] = 'a.created_at >= ?';
        $params[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to'] !== '') {
        // Tot en met de gekozen dag: alles vóór 00:00 van de dag erna
        $where[] = 'a.created_at < ?';
        $params[] = (new DateTimeImmutable($f['to']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    }
    if ($f['warnings']) {
        $where[] = 'a.action IN (' . implode(',', array_fill(0, count(AUDIT_WARNINGS), '?')) . ')';
        array_push($params, ...AUDIT_WARNINGS);
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

function auditCount(array $f): int
{
    [$where, $params] = auditWhere($f);
    $stmt = db()->prepare("SELECT COUNT(*) FROM audit_log a $where");
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

/**
 * Regels met de laatst bekende titel van het document (uit de controles).
 */
function auditRows(array $f, ?int $limit = null, int $offset = 0): array
{
    [$where, $params] = auditWhere($f);
    $sql = "SELECT a.*, (SELECT r.title FROM reviews r WHERE r.page_id = a.page_id ORDER BY r.id DESC LIMIT 1) AS page_title
            FROM audit_log a $where ORDER BY a.id DESC";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Gebruikers die in het logboek voorkomen, voor de keuzelijst. */
function auditUsers(): array
{
    return db()->query('SELECT DISTINCT username FROM audit_log WHERE username <> \'\' ORDER BY username')->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Download van de gefilterde regels als CSV (puntkomma's en BOM, zodat Excel het goed opent).
 */
function auditExportCsv(array $f): never
{
    $rows = auditRows($f);
    govAudit('audit_exported', null, count($rows) . ' regels' . (auditHasFilters($f) ? ', gefilterd' : ''));

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="logboek-' . date('Y-m-d-His') . '.csv"');
    header('Cache-Control: private, no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Tijd', 'Gebruiker', 'Actie', 'Actiecode', 'Document', 'Documenttitel', 'Details'], ';');
    // Tekst die met = + - @ begint zou Excel als formule uitvoeren
    $cell = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
    foreach ($rows as $row) {
        fputcsv($out, array_map($cell, [
            date('d-m-Y H:i:s', strtotime($row['created_at'])),
            $row['username'],
            auditLabel($row['action']),
            $row['action'],
            $row['page_id'] ?? '',
            $row['page_title'] ?? '',
            $row['detail'],
        ]), ';');
    }
    fclose($out);
    exit;
}
