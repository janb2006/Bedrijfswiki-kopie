<?php
/**
 * Governance: gebruikers, rollen, afdelingen en toegang per document.
 *
 * Toegangsregels (zie docs/governance.md):
 *  - visibility 'all'        : iedereen die is ingelogd mag de goedgekeurde versie lezen.
 *  - visibility 'restricted' : alleen de eigenaar, gekozen gebruikers, leden van gekozen afdelingen,
 *                              de toegewezen controleur en rollen met can_view_all.
 *  - Nieuwe of gewijzigde inhoud komt pas in de wiki en de AI na goedkeuring door een controleur.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/backend.php';

/* ---------- Gebruikers ---------- */

function govFindUser(string $username): ?array
{
    $stmt = db()->prepare(
        'SELECT u.*, r.name AS role_name, r.can_edit, r.can_review, r.can_manage, r.can_view_all, r.can_publish
         FROM users u JOIN roles r ON r.id = u.role_id WHERE u.username = ?'
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user) {
        return null;
    }
    foreach (['can_edit', 'can_review', 'can_manage', 'can_view_all', 'can_publish', 'active'] as $flag) {
        $user[$flag] = (bool)$user[$flag];
    }
    $stmt = db()->prepare(
        'SELECT d.id, d.name FROM user_departments ud JOIN departments d ON d.id = ud.department_id
         WHERE ud.username = ? ORDER BY d.name'
    );
    $stmt->execute([$username]);
    $departments = $stmt->fetchAll();
    $user['department_ids'] = array_map('intval', array_column($departments, 'id'));
    $user['department_names'] = array_column($departments, 'name');
    $user['display_name'] = $user['name'] !== '' ? $user['name'] : $user['username'];
    return $user;
}

/**
 * Zorgt dat een gebruiker die bij de backend kan inloggen ook hier bestaat.
 * Nieuwe gebruikers krijgen GOV_DEFAULT_ROLE; naam en e-mail komen uit de backend.
 */
function govEnsureUser(string $username): array
{
    $user = govFindUser($username);
    if ($user !== null) {
        if ($user['name'] === '' || $user['email'] === '') {
            $remote = govBackendUser($username);
            if ($remote) {
                db()->prepare("UPDATE users SET name = CASE WHEN name = '' THEN ? ELSE name END,
                               email = CASE WHEN email = '' THEN ? ELSE email END WHERE username = ?")
                    ->execute([mb_substr((string)($remote['name'] ?? ''), 0, 150), mb_substr((string)($remote['email'] ?? ''), 0, 190), $username]);
                $user = govFindUser($username);
            }
        }
        return $user;
    }

    $roleId = db()->prepare('SELECT id FROM roles WHERE name = ?');
    $roleId->execute([GOV_DEFAULT_ROLE]);
    $roleId = $roleId->fetchColumn() ?: db()->query('SELECT id FROM roles ORDER BY can_edit, can_review, can_manage, id LIMIT 1')->fetchColumn();
    $remote = govBackendUser($username) ?? [];
    db()->prepare('INSERT INTO users (username, name, email, role_id) VALUES (?, ?, ?, ?)')
        ->execute([$username, mb_substr((string)($remote['name'] ?? ''), 0, 150), mb_substr((string)($remote['email'] ?? ''), 0, 190), $roleId]);
    govAudit('user_created', null, 'Eerste login, rol ' . GOV_DEFAULT_ROLE, $username);
    return govFindUser($username);
}

function govBackendUser(string $username): ?array
{
    try {
        $data = backend('GET', '/users/' . rawurlencode($username), null, 5);
        return is_array($data) ? $data : null;
    } catch (BackendException $e) {
        return null;
    }
}

/**
 * De ingelogde gebruiker met rol en afdelingen.
 */
function govCurrentUser(): ?array
{
    static $cache = [];
    $username = (string)($_SESSION['user'] ?? '');
    if ($username === '') {
        return null;
    }
    if (!array_key_exists($username, $cache)) {
        $cache[$username] = govEnsureUser($username);
    }
    return $cache[$username];
}

function govRoles(): array
{
    return db()->query(
        'SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS user_count
         FROM roles r ORDER BY r.can_manage DESC, r.can_review DESC, r.can_edit DESC, r.name'
    )->fetchAll();
}

function govDepartments(): array
{
    return db()->query(
        'SELECT d.*, (SELECT COUNT(*) FROM user_departments ud WHERE ud.department_id = d.id) AS member_count
         FROM departments d ORDER BY d.name'
    )->fetchAll();
}

/**
 * Alle gebruikers met rol en afdelingen (voor keuzelijsten en beheer).
 */
function govUsers(bool $activeOnly = false): array
{
    $rows = db()->query(
        "SELECT u.username, u.name, u.email, u.active, u.role_id,
                CAST(u.password_hash IS NOT NULL AS integer) AS has_password,
                CAST(u.totp_secret IS NOT NULL OR (u.email_2fa = 1 AND u.email <> '') AS integer) AS has_2fa,
                r.name AS role_name, r.can_edit, r.can_review, r.can_manage, r.can_view_all, r.can_publish
         FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.name = '', u.name, u.username"
    )->fetchAll();
    $deps = [];
    foreach (db()->query('SELECT username, department_id FROM user_departments') as $row) {
        $deps[$row['username']][] = (int)$row['department_id'];
    }
    $out = [];
    foreach ($rows as $row) {
        if ($activeOnly && !$row['active']) {
            continue;
        }
        $row['department_ids'] = $deps[$row['username']] ?? [];
        $row['display_name'] = $row['name'] !== '' ? $row['name'] : $row['username'];
        $out[] = $row;
    }
    return $out;
}

/**
 * Actieve gebruikers die inhoud mogen goedkeuren (zonder $exclude, vier-ogenprincipe).
 */
function govReviewers(?string $exclude = null): array
{
    return array_values(array_filter(govUsers(true), function ($u) use ($exclude) {
        return $u['can_review'] && ($exclude === null || GOV_ALLOW_SELF_REVIEW || $u['username'] !== $exclude);
    }));
}

function govDisplayName(?string $username): string
{
    if ($username === null || $username === '') {
        return '—';
    }
    static $names = null;
    if ($names === null) {
        $names = [];
        foreach (db()->query('SELECT username, name FROM users') as $row) {
            $names[$row['username']] = $row['name'] !== '' ? $row['name'] : $row['username'];
        }
    }
    return $names[$username] ?? $username;
}

/* ---------- Documenten en toegang ---------- */

/**
 * Governance-gegevens van pagina's: eigenaar, zichtbaarheid, gebruikers, afdelingen,
 * goedgekeurde versie en de laatste controleronde. Pagina's zonder rij ontbreken in het resultaat.
 *
 * @param int[] $pageIds
 * @return array<int, array>
 */
function govDocs(array $pageIds): array
{
    $pageIds = array_values(array_unique(array_map('intval', $pageIds)));
    if (!$pageIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($pageIds), '?'));

    $stmt = db()->prepare("SELECT * FROM documents WHERE page_id IN ($in)");
    $stmt->execute($pageIds);
    $docs = [];
    foreach ($stmt as $row) {
        $row['users'] = [];
        $row['departments'] = [];
        $row['review'] = null;
        $row['dlp_findings'] = $row['dlp_findings'] ? (json_decode($row['dlp_findings'], true) ?: []) : [];
        $docs[(int)$row['page_id']] = $row;
    }

    $stmt = db()->prepare("SELECT page_id, username FROM document_users WHERE page_id IN ($in)");
    $stmt->execute($pageIds);
    foreach ($stmt as $row) {
        if (isset($docs[(int)$row['page_id']])) {
            $docs[(int)$row['page_id']]['users'][] = $row['username'];
        }
    }

    $stmt = db()->prepare("SELECT page_id, department_id FROM document_departments WHERE page_id IN ($in)");
    $stmt->execute($pageIds);
    foreach ($stmt as $row) {
        if (isset($docs[(int)$row['page_id']])) {
            $docs[(int)$row['page_id']]['departments'][] = (int)$row['department_id'];
        }
    }

    $stmt = db()->prepare(
        "SELECT r.* FROM reviews r
         JOIN (SELECT page_id, MAX(id) AS id FROM reviews WHERE page_id IN ($in) GROUP BY page_id) last ON last.id = r.id"
    );
    $stmt->execute($pageIds);
    foreach ($stmt as $row) {
        if (isset($docs[(int)$row['page_id']])) {
            $docs[(int)$row['page_id']]['review'] = $row;
        }
    }
    return $docs;
}

function govDoc(int $pageId): ?array
{
    return govDocs([$pageId])[$pageId] ?? null;
}

/**
 * Pagina's van vóór de governance hebben nog geen rij. Bij de eerste wijziging wordt de
 * huidige gepubliceerde inhoud bewaard als goedgekeurde versie, zodat de wiki die blijft tonen.
 */
function govEnsureDoc(array $page): array
{
    $doc = govDoc((int)$page['id']);
    if ($doc !== null) {
        return $doc;
    }
    $published = ($page['status'] ?? '') === 'published';
    db()->prepare(
        "INSERT INTO documents (page_id, owner, visibility, approved_version, approved_by, approved_at)
         VALUES (?, ?, 'all', ?, ?, ?)"
    )->execute([
        (int)$page['id'],
        (string)($page['owner'] ?? ''),
        $published ? (int)$page['version'] : null,
        $published ? 'systeem' : null,
        $published ? date('Y-m-d H:i:s') : null,
    ]);
    if ($published) {
        govSaveApproved($page);
    }
    return govDoc((int)$page['id']);
}

function govSetAccess(int $pageId, string $visibility, array $usernames, array $departmentIds): void
{
    $visibility = $visibility === 'restricted' ? 'restricted' : 'all';
    db()->prepare('UPDATE documents SET visibility = ? WHERE page_id = ?')->execute([$visibility, $pageId]);
    db()->prepare('DELETE FROM document_users WHERE page_id = ?')->execute([$pageId]);
    db()->prepare('DELETE FROM document_departments WHERE page_id = ?')->execute([$pageId]);
    if ($visibility !== 'restricted') {
        return;
    }
    $addUser = db()->prepare('INSERT INTO document_users (page_id, username) SELECT CAST(? AS integer), username FROM users WHERE username = ?
                              ON CONFLICT DO NOTHING');
    foreach (array_unique($usernames) as $username) {
        $addUser->execute([$pageId, (string)$username]);
    }
    $addDep = db()->prepare('INSERT INTO document_departments (page_id, department_id) SELECT CAST(? AS integer), id FROM departments WHERE id = ?
                             ON CONFLICT DO NOTHING');
    foreach (array_unique(array_map('intval', $departmentIds)) as $depId) {
        $addDep->execute([$pageId, $depId]);
    }
}

/**
 * Mag $user de inhoud van dit document zien (los van goedkeuring)?
 * $doc = null betekent een pagina van vóór de governance: zichtbaar voor iedereen.
 */
function govCanAccess(array $user, ?array $doc): bool
{
    if ($user['can_view_all'] || $doc === null || $doc['visibility'] !== 'restricted') {
        return true;
    }
    $username = $user['username'];
    if ($doc['owner'] === $username || in_array($username, $doc['users'], true)) {
        return true;
    }
    if (array_intersect($user['department_ids'], $doc['departments'])) {
        return true;
    }
    return govIsPendingReviewer($user, $doc);
}

function govIsPendingReviewer(array $user, ?array $doc): bool
{
    return $doc !== null && $doc['review'] !== null && $doc['review']['status'] === 'pending'
        && $doc['review']['reviewer'] === $user['username'];
}

/**
 * Staat er een goedgekeurde versie in de wiki?
 */
function govInWiki(?array $doc, array $page = []): bool
{
    if ($doc === null) {
        return ($page['status'] ?? '') === 'published';
    }
    return $doc['approved_at'] !== null;
}

/**
 * Mag $user de actuele (nog niet goedgekeurde) inhoud zien? Auteurs, eigenaar, controleur en beheer.
 */
function govCanSeeDraft(array $user, ?array $doc): bool
{
    if (!govCanAccess($user, $doc)) {
        return false;
    }
    return $user['can_edit'] || $user['can_manage'] || govIsPendingReviewer($user, $doc)
        || ($doc !== null && $doc['owner'] === $user['username']);
}

function govCanEdit(array $user, ?array $doc): bool
{
    return $user['can_edit'] && govCanAccess($user, $doc);
}

function govCanChangeAccess(array $user, ?array $doc): bool
{
    return $user['can_manage'] || ($user['can_edit'] && ($doc === null || $doc['owner'] === $user['username']));
}

function govCanDelete(array $user, ?array $doc, array $page): bool
{
    if ($user['can_manage']) {
        return true;
    }
    $owner = $doc['owner'] ?? (string)($page['owner'] ?? '');
    return $user['can_edit'] && $owner === $user['username'];
}

/**
 * Mag $user dit document zien in lijsten (data-overzicht, dashboard)?
 */
function govListable(array $user, ?array $doc, array $page): bool
{
    if (!govCanAccess($user, $doc)) {
        return false;
    }
    return govInWiki($doc, $page) || govCanSeeDraft($user, $doc);
}

/**
 * Pagina's waar $user geen toegang toe heeft. De AI-backend zoekt daar niet in
 * (excluded_page_ids), zodat vertrouwelijke stukken niet eens in de context van de AI komen.
 */
function govDeniedPageIds(array $user): array
{
    if ($user['can_view_all']) {
        return [];
    }
    $ids = db()->query("SELECT page_id FROM documents WHERE visibility = 'restricted'")->fetchAll(PDO::FETCH_COLUMN);
    $denied = [];
    foreach (govDocs($ids) as $id => $doc) {
        if (!govCanAccess($user, $doc)) {
            $denied[] = (int)$id;
        }
    }
    return $denied;
}

/* ---------- Goedgekeurde versie (wat de wiki toont) ---------- */

function govApprovedPath(int $pageId): string
{
    return rtrim(APPROVED_STORAGE_DIR, '\\/') . DIRECTORY_SEPARATOR . $pageId . '.json';
}

function govSaveApproved(array $page): void
{
    $dir = rtrim(APPROVED_STORAGE_DIR, '\\/');
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Map voor goedgekeurde versies kan niet worden aangemaakt.');
    }
    $data = [
        'title'   => (string)$page['title'],
        'content' => (string)$page['content'],
        'labels'  => array_values((array)($page['labels'] ?? [])),
        'version' => (int)($page['version'] ?? 0),
        'author'  => (string)($page['author'] ?? ''),
    ];
    if (file_put_contents(govApprovedPath((int)$page['id']), json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
        throw new RuntimeException('Goedgekeurde versie kan niet worden opgeslagen.');
    }
}

/**
 * De versie die in de wiki staat: de goedgekeurde kopie, of voor oude pagina's de backend-inhoud.
 * Null als er (nog) geen goedgekeurde versie is.
 */
function govWikiVersion(?array $doc, array $page): ?array
{
    if (!govInWiki($doc, $page)) {
        return null;
    }
    if ($doc !== null) {
        $file = govApprovedPath((int)$doc['page_id']);
        $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        if (is_array($data)) {
            return $data;
        }
    }
    return [
        'title'   => (string)($page['title'] ?? ''),
        'content' => (string)($page['content'] ?? ''),
        'labels'  => (array)($page['labels'] ?? []),
        'version' => (int)($page['version'] ?? 0),
        'author'  => (string)($page['author'] ?? ''),
    ];
}

function govForgetDoc(int $pageId): void
{
    foreach (['document_users', 'document_departments', 'reviews', 'documents'] as $table) {
        db()->prepare("DELETE FROM $table WHERE page_id = ?")->execute([$pageId]);
    }
    $file = govApprovedPath($pageId);
    if (is_file($file)) {
        unlink($file);
    }
}

/* ---------- Logboek en CSRF ---------- */

function govAudit(string $action, ?int $pageId = null, string $detail = '', ?string $username = null): void
{
    $username ??= (string)($_SESSION['user'] ?? '');
    db()->prepare('INSERT INTO audit_log (username, action, page_id, detail) VALUES (?, ?, ?, ?)')
        ->execute([$username, $action, $pageId, mb_substr($detail, 0, 500)]);
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfValid(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
