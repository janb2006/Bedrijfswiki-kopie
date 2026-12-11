<?php
/**
 * Gateway tussen de browser en de FastAPI-backend.
 * De browser praat niet meer rechtstreeks met de backend: hier worden rollen, vertrouwelijkheid,
 * DLP-controle en de controle-workflow afgedwongen.
 *
 * Aanroep: api/wiki.php?r=<backend-pad>, bijv. api/wiki.php?r=/pages/12
 * Antwoorden en foutmeldingen hebben dezelfde vorm als de backend ({ "detail": ... } bij een fout).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
require_once __DIR__ . '/../includes/images.php';

header('X-Content-Type-Options: nosniff');

function out(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fail(int $status, mixed $detail): never
{
    out(['detail' => $detail], $status);
}

if (!isLoggedIn()) {
    fail(401, 'Je bent niet ingelogd. Log opnieuw in.');
}
$user = govCurrentUser();
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && !csrfValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    fail(403, 'Je sessie is verlopen. Ververs de pagina.');
}

$route = parse_url((string)($_GET['r'] ?? ''));
$segments = array_map('rawurldecode', array_values(array_filter(explode('/', (string)($route['path'] ?? '')), 'strlen')));
parse_str((string)($route['query'] ?? ''), $query);
$body = [];
if (str_starts_with((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    $body = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($body)) {
        $body = [];
    }
}

try {
    $path = '/' . implode('/', $segments);
    $id = isset($segments[1]) && ctype_digit($segments[1]) ? (int)$segments[1] : 0;

    switch (true) {
        case $method === 'GET' && $path === '/labels':
            $labels = [];
            foreach (listablePages($user, []) as $p) {
                foreach ($p['labels'] ?? [] as $l) {
                    $labels[$l] = true;
                }
            }
            $labels = array_keys($labels);
            natcasesort($labels);
            out(array_values($labels));

        case $method === 'GET' && $path === '/documents/search':
            out(listablePages($user, $query));

        case $method === 'GET' && $path === '/documents/important':
            $pages = array_values(array_filter(
                backend('GET', '/documents/important?client=' . WIKI_CLIENT),
                fn ($p) => ($d = govDoc((int)$p['id'])) !== null ? govInWiki($d, $p) && govCanAccess($user, $d) : govInWiki(null, $p)
            ));
            out(array_map('stripContent', $pages));

        case $method === 'GET' && $path === '/stats':
            out(backend('GET', '/stats?client=' . WIKI_CLIENT));

        case $method === 'GET' && $path === '/activity':
            $limit = max(1, min(50, (int)($query['limit'] ?? 10)));
            $rows = backend('GET', '/activity?client=' . WIKI_CLIENT . '&limit=' . min(200, $limit * 5));
            $docs = govDocs(array_column($rows, 'page_id'));
            $visible = [];
            foreach ($rows as $row) {
                $doc = $docs[(int)$row['page_id']] ?? null;
                if (govCanAccess($user, $doc) && ($user['can_edit'] || govInWiki($doc, ['status' => 'published']))) {
                    $visible[] = $row;
                }
            }
            out(array_slice($visible, 0, $limit));

        case $method === 'GET' && $path === '/meta/edit':
            out(editMeta($user));

        case $method === 'POST' && $path === '/pages':
            out(savePage($user, null, $body));

        case $id > 0 && count($segments) === 2 && $segments[0] === 'pages':
            [$page, $doc] = loadPage($id);
            if ($method === 'GET') {
                if (!govCanSeeDraft($user, $doc)) {
                    fail(govCanAccess($user, $doc) && govInWiki($doc, $page) ? 403 : 404,
                        govCanAccess($user, $doc) ? 'Je hebt geen rechten om dit document te bewerken.' : 'Document niet gevonden.');
                }
                out(withGovernance($user, $page, $doc));
            }
            if ($method === 'PUT') {
                out(savePage($user, $page, $body));
            }
            if ($method === 'DELETE') {
                if (!govCanDelete($user, $doc, $page)) {
                    fail(403, 'Alleen de eigenaar of een beheerder kan dit document verwijderen.');
                }
                backend('DELETE', '/pages/' . $id);
                imageDeleteForPage($id);
                govForgetDoc($id);
                govAudit('page_deleted', $id, (string)$page['title']);
                out(['ok' => true]);
            }
            break;

        case $id > 0 && $segments[0] === 'pages' && ($segments[2] ?? '') === 'index':
            fail(403, 'Indexeren voor de AI gebeurt automatisch zodra de controleur de inhoud goedkeurt.');

        case $id > 0 && $segments[0] === 'pages' && ($segments[2] ?? '') === 'files':
            [$page, $doc] = loadPage($id);
            $canRead = govCanSeeDraft($user, $doc) || (govCanAccess($user, $doc) && govInWiki($doc, $page));
            if (!$canRead) {
                fail(404, 'Document niet gevonden.');
            }
            if ($method === 'GET' && count($segments) === 3) {
                out(backend('GET', '/pages/' . $id . '/files'));
            }
            if ($method === 'GET' && count($segments) === 4) {
                streamFile($id, $segments[3]);
            }
            if ($method === 'POST' && count($segments) === 3) {
                if (!govCanEdit($user, $doc)) {
                    fail(403, 'Je hebt geen rechten om bestanden toe te voegen.');
                }
                $file = $_FILES['file'] ?? null;
                if (!is_array($file) || (int)$file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                    fail(400, 'Geen bestand ontvangen.');
                }
                $result = backendUpload('/pages/' . $id . '/files', $file['tmp_name'], basename((string)$file['name']), (string)$file['type']);
                govAudit('file_uploaded', $id, basename((string)$file['name']));
                out($result);
            }
            break;

        case count($segments) >= 2 && $segments[0] === 'users':
            out(userRoute($user, $method, $segments, $body));
    }

    fail(404, 'Onbekende aanvraag.');
} catch (BackendException $e) {
    fail($e->status() >= 400 ? $e->status() : 502, $e->getMessage());
} catch (WorkflowException $e) {
    fail(422, $e->getMessage());
}

/* ---------- Documenten ---------- */

function loadPage(int $id): array
{
    $page = backendPage($id);
    if ($page === null || ($page['client'] ?? WIKI_CLIENT) !== WIKI_CLIENT) {
        fail(404, 'Document niet gevonden.');
    }
    return [$page, govDoc($id)];
}

function stripContent(array $page): array
{
    unset($page['content']);
    return $page;
}

/**
 * Zoekresultaten van de backend, gefilterd op toegang en aangevuld met governance-velden.
 */
function listablePages(array $user, array $query): array
{
    $params = ['client' => WIKI_CLIENT];
    foreach (['title', 'label', 'date', 'user'] as $key) {
        $params[$key] = (string)($query[$key] ?? '');
    }
    $pages = backend('GET', '/documents/search?' . http_build_query($params));
    $docs = govDocs(array_column($pages, 'id'));
    $out = [];
    foreach ($pages as $page) {
        $doc = $docs[(int)$page['id']] ?? null;
        if (!govListable($user, $doc, $page)) {
            continue;
        }
        $review = $doc['review'] ?? null;
        $page = stripContent($page);
        $page['in_wiki'] = govInWiki($doc, $page);
        $page['review_status'] = $review['status'] ?? null;
        $page['visibility'] = $doc['visibility'] ?? 'all';
        $page['can_edit'] = govCanEdit($user, $doc);
        $page['can_delete'] = govCanDelete($user, $doc, $page);
        $out[] = $page;
    }
    return $out;
}

function withGovernance(array $user, array $page, ?array $doc): array
{
    $review = $doc['review'] ?? null;
    $page['governance'] = [
        'owner'             => $doc['owner'] ?? (string)($page['owner'] ?? ''),
        'visibility'        => $doc['visibility'] ?? 'all',
        'users'             => $doc['users'] ?? [],
        'departments'       => $doc['departments'] ?? [],
        'in_wiki'           => govInWiki($doc, $page),
        'approved_version'  => $doc['approved_version'] ?? null,
        'approved_by'       => isset($doc['approved_by']) ? govDisplayName($doc['approved_by']) : null,
        'approved_at'       => $doc['approved_at'] ?? null,
        'dlp_findings'      => $doc['dlp_findings'] ?? [],
        'can_edit'          => govCanEdit($user, $doc),
        'can_change_access' => govCanChangeAccess($user, $doc),
        'can_delete'        => govCanDelete($user, $doc, $page),
        'review'            => $review === null ? null : [
            'id'            => (int)$review['id'],
            'status'        => $review['status'],
            'version'       => (int)$review['version'],
            'reviewer'      => $review['reviewer'],
            'reviewer_name' => govDisplayName($review['reviewer']),
            'submitted_by'  => govDisplayName($review['submitted_by']),
            'note'          => $review['note'],
            'decided_at'    => $review['decided_at'],
        ],
    ];
    return $page;
}

/**
 * Nieuw document (POST /pages) of wijziging (PUT /pages/{id}).
 * Body: title, content, labels, access {visibility, users, departments}, reviewer, dlp_ack
 * De status kan hier niet worden gezet: publiceren gebeurt alleen via goedkeuring.
 */
function savePage(array $user, ?array $page, array $body): array
{
    $doc = $page === null ? null : govEnsureDoc($page);
    if ($page === null ? !$user['can_edit'] : !govCanEdit($user, $doc)) {
        fail(403, 'Je rol (' . $user['role_name'] . ') mag geen documenten maken of bewerken.');
    }

    $title = trim((string)($body['title'] ?? ($page['title'] ?? '')));
    $content = (string)($body['content'] ?? ($page['content'] ?? ''));
    $labels = array_values(array_unique(array_filter(array_map(
        fn ($l) => trim((string)$l), (array)($body['labels'] ?? ($page['labels'] ?? []))), 'strlen')));
    if ($title === '' || trim($content) === '') {
        fail(422, 'Vul een titel en inhoud in.');
    }

    // Toegang: alleen eigenaar of beheerder mag die wijzigen
    $access = [
        'visibility'  => $doc['visibility'] ?? 'all',
        'users'       => $doc['users'] ?? [],
        'departments' => $doc['departments'] ?? [],
    ];
    if (isset($body['access']) && is_array($body['access']) && govCanChangeAccess($user, $doc)) {
        $access = [
            'visibility'  => ($body['access']['visibility'] ?? '') === 'restricted' ? 'restricted' : 'all',
            'users'       => array_values(array_map('strval', (array)($body['access']['users'] ?? []))),
            'departments' => array_values(array_map('intval', (array)($body['access']['departments'] ?? []))),
        ];
    }

    // Rollen met "Geen controle" mogen zonder controleur publiceren; kiezen ze er wel een, dan gaat het gewoon ter controle.
    $reviewer = trim((string)($body['reviewer'] ?? ''));
    $publishDirect = $reviewer === '' && $user['can_publish'];
    if ($reviewer === '' && !$publishDirect) {
        fail(422, 'Kies een controleur. Die moet de inhoud goedkeuren voordat het document in de wiki en de AI komt.');
    }
    if (!GOV_ALLOW_SELF_REVIEW && $reviewer === $user['username']) {
        fail(422, 'Je kunt je eigen inhoud niet goedkeuren. Kies een andere controleur.');
    }

    // DLP: gevoelige gegevens in een document dat voor iedereen zichtbaar is
    $findings = dlpScan($title . "\n" . $content);
    $ack = !empty($body['dlp_ack']);
    if (dlpHasHigh($findings) && $access['visibility'] === 'all' && !$ack) {
        govAudit('dlp_blocked', $page['id'] ?? null, implode(', ', array_column($findings, 'type')));
        fail(409, [
            'code'     => 'dlp',
            'message'  => 'Dit document bevat mogelijk gevoelige gegevens en is zichtbaar voor alle medewerkers.',
            'findings' => $findings,
        ]);
    }

    $unchanged = $page !== null && $title === $page['title'] && $content === $page['content']
        && $labels == array_values((array)$page['labels']);

    if ($page === null) {
        $created = backend('POST', '/pages', [
            'client' => WIKI_CLIENT, 'title' => $title, 'content' => $content,
            'author' => $user['username'], 'owner' => $user['username'], 'labels' => $labels,
        ]);
        $page = backend('PUT', '/pages/' . (int)$created['id'], ['last_edited_by' => $user['username'], 'status' => 'concept']);
        db()->prepare('INSERT INTO documents (page_id, owner) VALUES (?, ?)')->execute([(int)$page['id'], $user['username']]);
        govAudit('page_created', (int)$page['id'], $title);
    } elseif (!$unchanged) {
        $page = backend('PUT', '/pages/' . (int)$page['id'], [
            'title' => $title, 'content' => $content, 'labels' => $labels,
            'last_edited_by' => $user['username'], 'status' => 'concept',
        ]);
        govAudit('page_updated', (int)$page['id'], 'v' . $page['version']);
    }

    $pageId = (int)$page['id'];
    govSetAccess($pageId, $access['visibility'], $access['users'], $access['departments']);
    db()->prepare('UPDATE documents SET dlp_findings = ?, dlp_ack_by = ? WHERE page_id = ?')->execute([
        $findings ? json_encode($findings, JSON_UNESCAPED_UNICODE) : null,
        $ack && dlpHasHigh($findings) ? $user['username'] : null,
        $pageId,
    ]);
    if ($ack && dlpHasHigh($findings)) {
        govAudit('dlp_acknowledged', $pageId, implode(', ', array_column($findings, 'type')));
    }
    imageLinkToPage($pageId, $content, $user['username']);

    // Elke inhoudelijke wijziging gaat langs de controleur. Alleen toegang aangepast? Dan geen nieuwe controle.
    $doc = govDoc($pageId);
    $alreadyApproved = $unchanged && govInWiki($doc, $page) && (int)$doc['approved_version'] === (int)$page['version'];
    $notice = match (true) {
        $alreadyApproved => 'Toegang opgeslagen. De inhoud was al goedgekeurd.',
        $publishDirect   => wfPublishDirect($page, $user),
        default          => wfSubmit($page, $user, $reviewer),
    };
    if ($publishDirect && !$alreadyApproved) {
        $page = backendPage($pageId) ?? $page;
    }

    $result = withGovernance($user, $page, govDoc($pageId));
    $result['notice'] = $notice;
    return $result;
}

function streamFile(int $pageId, string $name): never
{
    [$status, $type, $headers, $data] = backendRaw('/pages/' . $pageId . '/files/' . rawurlencode($name));
    if ($status >= 400) {
        fail($status, 'Bestand niet gevonden.');
    }
    $inline = preg_match('#^(application/pdf|image/(png|jpeg|gif|webp)|text/plain)#i', $type);
    $safeName = preg_replace('/[^\p{L}\p{N} ._()-]+/u', '_', $name);
    header('Content-Type: ' . ($inline ? $type : 'application/octet-stream'));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safeName . '"');
    header('Content-Security-Policy: default-src \'none\'; style-src \'unsafe-inline\'; sandbox');
    header('Cache-Control: private, no-store');
    echo $data;
    exit;
}

/**
 * Keuzelijsten voor de editor: controleurs, gebruikers en afdelingen.
 */
function editMeta(array $user): array
{
    $users = array_map(fn ($u) => ['username' => $u['username'], 'name' => $u['display_name']], govUsers(true));
    $reviewers = array_map(fn ($u) => ['username' => $u['username'], 'name' => $u['display_name'] . ' (' . $u['role_name'] . ')'],
        govReviewers($user['username']));
    $departments = array_map(fn ($d) => ['id' => (int)$d['id'], 'name' => $d['name']], govDepartments());

    // Standaardcontroleur: de laatst gekozen controleur van deze gebruiker
    $stmt = db()->prepare('SELECT reviewer FROM reviews WHERE submitted_by = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$user['username']]);
    $last = $stmt->fetchColumn();
    $valid = array_column($reviewers, 'username');
    return [
        'me'               => ['username' => $user['username'], 'role' => $user['role_name'], 'can_edit' => $user['can_edit']],
        'users'            => $users,
        'reviewers'        => $reviewers,
        'departments'      => $departments,
        'can_publish'      => (bool)$user['can_publish'],
        // Rollen met "Geen controle" publiceren standaard direct; anderen krijgen hun laatst gekozen controleur
        'default_reviewer' => $user['can_publish'] ? null : (in_array($last, $valid, true) ? $last : ($valid[0] ?? null)),
    ];
}

/* ---------- Gebruikersinstellingen ---------- */

function userRoute(array $user, string $method, array $segments, array $body): mixed
{
    $username = $segments[1];
    if ($username !== $user['username']) {
        fail(403, 'Je kunt alleen je eigen instellingen bekijken en wijzigen.');
    }
    $local = govFindUser($username);

    if ($method === 'GET' && count($segments) === 2) {
        $remote = govBackendUser($username) ?? [];
        return array_merge(
            ['username' => $username, 'name' => '', 'email' => '', 'role' => '', 'company' => '',
             'email_notifications' => 0, 'dark_mode' => 0, 'language' => 'nl'],
            $remote,
            ['name' => $local['name'] ?: ($remote['name'] ?? ''), 'email' => $local['email'] ?: ($remote['email'] ?? '')]
        );
    }

    if ($method === 'PUT' && count($segments) === 2) {
        $email = trim((string)($body['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fail(422, 'Vul een geldig e-mailadres in.');
        }
        // Ander e-mailadres: tweestapsverificatie per e-mail gaat uit tot je het nieuwe adres bevestigt
        db()->prepare('UPDATE users SET email_2fa = CASE WHEN email = ? THEN email_2fa ELSE 0 END, name = ?, email = ? WHERE username = ?')
            ->execute([$email, mb_substr(trim((string)($body['name'] ?? '')), 0, 150), $email, $username]);
        try {
            backend('PUT', '/users/' . rawurlencode($username), $body);
        } catch (BackendException $e) {
            if ($e->status() !== 404) {
                throw $e;
            }
        }
        return ['ok' => true];
    }

    if ($method === 'POST' && ($segments[2] ?? '') === 'password') {
        $current = (string)($body['current_password'] ?? '');
        $new = (string)($body['new_password'] ?? '');
        if (($tooShort = passwordTooShort($new)) !== null) {
            fail(422, $tooShort);
        }
        if ($local['password_hash'] !== null) {
            // Oud lokaal wachtwoord: het nieuwe wachtwoord komt op de server, het lokale wordt gewist
            if (!password_verify($current, $local['password_hash'])) {
                fail(422, 'Het huidige wachtwoord klopt niet.');
            }
            backendCreateUser($username, $new, (string)$local['name'], (string)$local['email']);
            db()->prepare('UPDATE users SET password_hash = NULL WHERE username = ?')->execute([$username]);
        } else {
            backend('POST', '/users/' . rawurlencode($username) . '/password', ['current_password' => $current, 'new_password' => $new]);
        }
        govAudit('password_changed');
        return ['ok' => true];
    }

    fail(404, 'Onbekende aanvraag.');
}
