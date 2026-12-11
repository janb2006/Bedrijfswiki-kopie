<?php
/**
 * Beheer: gebruikers, afdelingen en rollen, plus de verstuurde e-mails en het logboek.
 * Alleen voor rollen met can_manage.
 */
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/audit.php';
require_once __DIR__ . '/includes/theme.php';
require_once __DIR__ . '/includes/invites.php';
$user = requirePermission('can_manage');

$tabs = ['users' => 'Gebruikers', 'departments' => 'Afdelingen', 'roles' => 'Rollen', 'mail' => 'E-mails', 'audit' => 'Logboek'];
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'users';

/* ---------- Logboek exporteren (vóór de HTML, want het is een download) ---------- */
if ($tab === 'audit' && ($_GET['export'] ?? '') === 'csv') {
    auditExportCsv(auditFilters($_GET));
}

/* ---------- Opslaan ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrfValid($_POST['csrf'] ?? null)) {
            throw new RuntimeException('Je sessie is verlopen. Probeer het opnieuw.');
        }
        $message = adminAction((string)($_POST['action'] ?? ''), $_POST, $user);
        $_SESSION['flash'] = ['success', $message];
    } catch (RuntimeException | PDOException $e) {
        if (dbIsDuplicate($e)) {
            $text = 'Deze naam bestaat al.';
        } elseif ($e instanceof PDOException) {
            // Databasefouten niet aan de gebruiker tonen (ze kunnen tabel- en kolomnamen bevatten)
            error_log('[bedrijfswiki] beheer: ' . $e->getMessage());
            $text = 'Opslaan is mislukt door een fout in de database. De details staan in het logboek van de server.';
        } else {
            $text = $e->getMessage();
        }
        $_SESSION['flash'] = ['error', $text];
    }
    header('Location: admin.php?tab=' . urlencode($tab));
    exit;
}

function adminAction(string $action, array $in, array $me): string
{
    $pdo = db();
    switch ($action) {
        case 'user_add':
            $username = trim((string)($in['username'] ?? ''));
            if (!preg_match('/^[A-Za-z0-9._@\-]{2,100}$/', $username)) {
                throw new RuntimeException('Gebruikersnaam: 2-100 tekens, alleen letters, cijfers en . _ @ -');
            }
            if (govFindUser($username) !== null) {
                throw new RuntimeException('Deze gebruikersnaam bestaat al.');
            }
            // Eerst het account op de server (met wachtwoord), dan pas lokaal: rol, afdelingen, naam en e-mail
            $password = (string)($in['password'] ?? '');
            $name = adminName($in);
            $email = adminEmail($in);
            $roleId = adminRoleId($in);
            if ($password !== '') {
                backendSetPassword($username, adminPassword($password), $name, $email);
            }
            $pdo->prepare('INSERT INTO users (username, name, email, role_id) VALUES (?, ?, ?, ?)')
                ->execute([$username, $name, $email, $roleId]);
            adminSetDepartments($username, (array)($in['departments'] ?? []));
            govAudit('admin_user_added', null, $username . ($password !== '' ? ', wachtwoord op de server' : ''));
            return 'Gebruiker ' . $username . ' is toegevoegd' . ($password !== '' ? ' en kan inloggen.' : '. Zonder wachtwoord kan hij alleen inloggen met een bestaand account op de server.');

        case 'user_save':
            $username = (string)($in['username'] ?? '');
            $target = govFindUser($username) ?? throw new RuntimeException('Gebruiker niet gevonden.');
            $roleId = adminRoleId($in);
            $active = !empty($in['active']);
            if ($username === $me['username'] && !$active) {
                throw new RuntimeException('Je kunt je eigen account niet deactiveren.');
            }
            // Nieuw wachtwoord: alleen op de server; een oud lokaal wachtwoord wordt gewist
            $newPassword = (string)($in['password'] ?? '');
            if ($newPassword !== '') {
                backendSetPassword($username, adminPassword($newPassword), adminName($in), adminEmail($in));
            }
            $pdo->beginTransaction();
            // Ander e-mailadres: tweestapsverificatie per e-mail gaat uit (het nieuwe adres is niet bevestigd)
            $pdo->prepare('UPDATE users SET email_2fa = CASE WHEN email = ? THEN email_2fa ELSE 0 END,
                           name = ?, email = ?, role_id = ?, active = ? WHERE username = ?')
                ->execute([adminEmail($in), adminName($in), adminEmail($in), $roleId, $active ? 1 : 0, $username]);
            if ($newPassword !== '') {
                $pdo->prepare('UPDATE users SET password_hash = NULL WHERE username = ?')->execute([$username]);
            }
            adminSetDepartments($username, (array)($in['departments'] ?? []));
            adminRequireManager($pdo);
            $pdo->commit();
            govAudit('admin_user_saved', null, $username . ': rol ' . $roleId . ($active ? '' : ', gedeactiveerd'));
            return 'Gebruiker ' . ($target['display_name']) . ' is opgeslagen.';

        case 'user_delete':
            $username = (string)($in['username'] ?? '');
            if ($username === $me['username']) {
                throw new RuntimeException('Je kunt je eigen account niet verwijderen.');
            }
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM users WHERE username = ?')->execute([$username]);
            adminRequireManager($pdo);
            // Ook het account met wachtwoord op de server verwijderen, anders kan hij nog inloggen
            // en maakt die login hem hier opnieuw aan. Lukt dat niet, dan blijft alles zoals het was.
            try {
                backendDeleteUser($username);
            } catch (BackendException $e) {
                $pdo->rollBack();
                throw new RuntimeException('De gebruiker is niet verwijderd: ' . $e->getMessage());
            }
            $pdo->commit();
            govAudit('admin_user_deleted', null, $username);
            return 'Gebruiker ' . $username . ' is verwijderd.';

        case 'user_2fa_reset':
            // Telefoon kwijt of nieuw: de koppeling met de authenticator-app wissen
            $username = (string)($in['username'] ?? '');
            $target = govFindUser($username) ?? throw new RuntimeException('Gebruiker niet gevonden.');
            twoFactorReset($username);
            govAudit('admin_2fa_reset', null, $username);
            return 'Tweestapsverificatie van ' . $target['display_name'] . ' is gereset. Hij kan het opnieuw instellen bij Instellingen.';

        case 'dept_add':
        case 'dept_save':
            $name = trim((string)($in['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 100) {
                throw new RuntimeException('Vul een naam in (maximaal 100 tekens).');
            }
            if ($action === 'dept_add') {
                $pdo->prepare('INSERT INTO departments (name) VALUES (?)')->execute([$name]);
            } else {
                $pdo->prepare('UPDATE departments SET name = ? WHERE id = ?')->execute([$name, (int)($in['id'] ?? 0)]);
            }
            govAudit('admin_' . $action, null, $name);
            return 'Afdeling ' . $name . ' is opgeslagen.';

        case 'dept_delete':
            $pdo->prepare('DELETE FROM departments WHERE id = ?')->execute([(int)($in['id'] ?? 0)]);
            govAudit('admin_dept_deleted', null, (string)(int)($in['id'] ?? 0));
            return 'Afdeling is verwijderd. Documenten die alleen voor deze afdeling waren, zijn nu alleen zichtbaar voor de eigenaar en gekozen gebruikers.';

        case 'role_add':
        case 'role_save':
            $name = trim((string)($in['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 50) {
                throw new RuntimeException('Vul een rolnaam in (maximaal 50 tekens).');
            }
            $flags = [];
            foreach (['can_edit', 'can_review', 'can_manage', 'can_view_all', 'can_publish'] as $flag) {
                $flags[] = !empty($in[$flag]) ? 1 : 0;
            }
            $description = mb_substr(trim((string)($in['description'] ?? '')), 0, 255);
            $pdo->beginTransaction();
            if ($action === 'role_add') {
                $pdo->prepare('INSERT INTO roles (name, description, can_edit, can_review, can_manage, can_view_all, can_publish) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$name, $description, ...$flags]);
            } else {
                $pdo->prepare('UPDATE roles SET name = ?, description = ?, can_edit = ?, can_review = ?, can_manage = ?, can_view_all = ?, can_publish = ? WHERE id = ?')
                    ->execute([$name, $description, ...$flags, (int)($in['id'] ?? 0)]);
            }
            adminRequireManager($pdo);
            $pdo->commit();
            govAudit('admin_' . $action, null, $name . ' ' . implode('', $flags));
            return 'Rol ' . $name . ' is opgeslagen.';

        case 'invite_create':
            if (!REGISTRATION_ENABLED) {
                throw new RuntimeException('Uitnodigingen staan uit (REGISTRATION_ENABLED in includes/config.php).');
            }
            $invite = inviteCreate($in, $me);
            if ($invite['mailed']) {
                return 'Uitnodiging gemaakt en gemaild naar ' . $invite['email'] . '.'
                    . (MAIL_TRANSPORT === 'log' ? ' De e-mail staat onder E-mails (MAIL_TRANSPORT = log).' : '');
            }
            return 'Uitnodiging gemaakt. Kopieer de link hieronder en stuur hem naar je collega.';

        case 'invite_revoke':
            inviteRevoke((int)($in['id'] ?? 0));
            return 'Uitnodiging ingetrokken. De link werkt niet meer.';

        case 'role_delete':
            $id = (int)($in['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role_id = ?');
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                throw new RuntimeException('Deze rol is nog aan gebruikers gekoppeld. Geef die eerst een andere rol.');
            }
            $pdo->prepare('DELETE FROM roles WHERE id = ?')->execute([$id]);
            govAudit('admin_role_deleted', null, (string)$id);
            return 'Rol is verwijderd.';
    }
    throw new RuntimeException('Onbekende actie.');
}

function adminName(array $in): string
{
    return mb_substr(trim((string)($in['name'] ?? '')), 0, 150);
}

function adminEmail(array $in): string
{
    $email = trim((string)($in['email'] ?? ''));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Ongeldig e-mailadres: ' . $email);
    }
    return $email;
}

/** Controleert een nieuw wachtwoord. Het wordt niet hier opgeslagen, maar op de server (backendSetPassword). */
function adminPassword(string $password): string
{
    if (($tooShort = passwordTooShort($password)) !== null) {
        throw new RuntimeException($tooShort);
    }
    return $password;
}

function adminRoleId(array $in): int
{
    $stmt = db()->prepare('SELECT id FROM roles WHERE id = ?');
    $stmt->execute([(int)($in['role_id'] ?? 0)]);
    return (int)($stmt->fetchColumn() ?: throw new RuntimeException('Kies een rol.'));
}

function adminSetDepartments(string $username, array $ids): void
{
    db()->prepare('DELETE FROM user_departments WHERE username = ?')->execute([$username]);
    $stmt = db()->prepare('INSERT INTO user_departments (username, department_id) SELECT CAST(? AS text), id FROM departments WHERE id = ?
                           ON CONFLICT DO NOTHING');
    foreach (array_unique(array_map('intval', $ids)) as $id) {
        $stmt->execute([$username, $id]);
    }
}

/** Er moet altijd minstens één actieve beheerder overblijven. */
function adminRequireManager(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE u.active = 1 AND r.can_manage = 1')->fetchColumn();
    if ($count === 0) {
        $pdo->rollBack();
        throw new RuntimeException('Er moet minstens één actieve gebruiker met beheerrechten overblijven.');
    }
}

/* ---------- Gegevens voor de weergave ---------- */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$roles = govRoles();
$departments = govDepartments();
$users = govUsers();
$permissions = [
    'can_edit'     => ['Bewerken', 'Documenten maken en bewerken (gaat altijd langs een controleur)'],
    'can_review'   => ['Controleren', 'Inhoud van anderen goedkeuren of afkeuren'],
    'can_manage'   => ['Beheer', 'Deze beheerpagina gebruiken en elke controle afronden'],
    'can_view_all' => ['Alles zien', 'Ook vertrouwelijke documenten zien zonder toegewezen te zijn'],
    'can_publish'  => ['Geen controle', 'Eigen documenten direct publiceren en indexeren voor de AI, zonder controleur'],
];
$csrf = csrfToken();

$pageTitle = 'Beheer';
$activePage = 'admin';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <header class="page-header">
    <div>
      <p class="crumbs">Systeem</p>
      <h1 class="page-title">Beheer</h1>
      <p class="page-sub">Gebruikers, afdelingen, rollen, verstuurde e-mails en het logboek.</p>
    </div>
    <?php if (REGISTRATION_ENABLED): ?>
      <div class="page-actions">
        <a href="register.php" class="btn btn-secondary" title="Bedrijfsgegevens en stijl vervangen en een beheerder toevoegen">Bedrijf opnieuw registreren</a>
      </div>
    <?php endif; ?>
  </header>

  <?php $tabCounts = ['users' => count($users), 'departments' => count($departments), 'roles' => count($roles)]; ?>
  <nav class="tabs" aria-label="Beheeronderdelen">
    <?php foreach ($tabs as $key => $label): ?>
      <a href="admin.php?tab=<?= $key ?>" class="<?= $tab === $key ? 'active' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
        <?= e($label) ?><?php if (isset($tabCounts[$key])): ?> <span class="tab-count"><?= $tabCounts[$key] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($flash): ?>
    <p class="upload-status is-<?= e($flash[0]) ?> page-flash"><?= e($flash[1]) ?></p>
  <?php endif; ?>

<?php if ($tab === 'users'): $depNames = array_column($departments, 'name', 'id'); $invites = REGISTRATION_ENABLED ? inviteList() : []; ?>
  <?php if (REGISTRATION_ENABLED): ?>
  <section class="card card-flush invites-card">
    <div class="admin-toolbar">
      <p class="form-hint"><strong>Collega's uitnodigen.</strong> Maak een link met een rol en afdeling. Je collega maakt daarmee zelf een account aan.
        Kies "meerdere personen" voor bijvoorbeeld een demo met een hele afdeling.</p>
      <details class="admin-add"<?= $invites ? '' : ' open' ?>>
        <summary class="btn btn-primary">+ Collega uitnodigen</summary>
        <form method="post" action="admin.php?tab=users" autocomplete="off" class="admin-panel">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="invite_create">
          <div class="form-grid-3">
            <div class="form-group">
              <label class="form-label" for="invite-role">Rol</label>
              <select class="form-select" id="invite-role" name="role_id">
                <?php foreach ($roles as $r): ?>
                  <option value="<?= (int)$r['id'] ?>" <?= $r['name'] === 'Auteur' ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="invite-uses">Voor</label>
              <select class="form-select" id="invite-uses" name="uses">
                <option value="one">Eén persoon</option>
                <option value="many">Meerdere personen</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="invite-days">Geldig</label>
              <select class="form-select" id="invite-days" name="days">
                <?php foreach (INVITE_DAYS as $days => $label): ?>
                  <option value="<?= $days ?>" <?= $days === 7 ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="invite-email">E-mailadres (optioneel)</label>
            <input class="form-input" id="invite-email" name="email" type="email" placeholder="Bij één persoon wordt de link ook gemaild">
          </div>
          <span class="form-label">Afdelingen</span>
          <div class="check-list check-list-inline">
            <?php foreach ($departments as $d): ?>
              <label><input type="checkbox" name="departments[]" value="<?= (int)$d['id'] ?>"> <?= e($d['name']) ?></label>
            <?php endforeach; ?>
          </div>
          <div class="admin-panel-actions">
            <button class="btn btn-primary" type="submit">Link maken</button>
          </div>
        </form>
      </details>
    </div>

    <?php if ($invites): ?>
      <div class="admin-list">
        <?php foreach ($invites as $i => $inv): $open = $inv['status'] === 'Open'; ?>
          <div class="invite-row pop-in<?= $open ? '' : ' is-closed' ?>" style="--i: <?= min($i, 12) ?>">
            <div class="invite-info">
              <strong><?= $inv['email'] !== '' ? e($inv['email']) : ($inv['max_uses'] === null ? 'Iedereen met de link' : 'Eén persoon met de link') ?></strong>
              <span>
                <span class="tag"><?= e($inv['role_name']) ?></span>
                <?php foreach ($inv['department_ids'] as $depId): ?><?php if (isset($depNames[$depId])): ?><span class="tag"><?= e($depNames[$depId]) ?></span><?php endif; ?><?php endforeach; ?>
                <span class="admin-muted">
                  <?= (int)$inv['uses'] ?><?= $inv['max_uses'] !== null ? ' van ' . (int)$inv['max_uses'] : '' ?> gebruikt<?= $open ? ' · geldig tot ' . e(date('d-m-Y H:i', strtotime($inv['expires_at']))) : '' ?>
                </span>
                <span class="tag <?= $open ? 'tag-approved' : '' ?>"><?= e($inv['status']) ?></span>
              </span>
            </div>
            <?php if ($open): ?>
              <div class="invite-link">
                <input class="form-input input-sm" value="<?= e(inviteUrl($inv['token'])) ?>" readonly aria-label="Uitnodigingslink" onclick="this.select()">
                <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e(inviteUrl($inv['token'])) ?>">Kopiëren</button>
                <form method="post" action="admin.php?tab=users" onsubmit="return confirm('Deze uitnodiging intrekken? De link werkt dan niet meer.')">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="action" value="invite_revoke">
                  <input type="hidden" name="id" value="<?= (int)$inv['id'] ?>">
                  <button class="btn btn-link-danger btn-sm" type="submit">Intrekken</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <script>
    /* Uitnodigingslink kopiëren, met een melding bovenaan */
    document.querySelectorAll('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(btn.dataset.copy);
        if (window.toast) window.toast('Link gekopieerd. Stuur hem naar je collega.');
      } catch (e) {
        btn.previousElementSibling.select();
        if (window.toast) window.toast('Kopiëren lukte niet automatisch. De link is geselecteerd: druk op Ctrl+C.', 'error');
      }
    }));
  </script>
  <?php endif; ?>

  <section class="card card-flush<?= REGISTRATION_ENABLED ? ' section-gap' : '' ?>">
    <div class="admin-toolbar">
      <p class="form-hint">Gebruikers van de backend worden bij hun eerste login automatisch aangemaakt met de rol <?= e(GOV_DEFAULT_ROLE) ?>.
        Wachtwoorden staan alleen op de server, niet in deze website. Een wachtwoord dat je hier invult, gaat direct naar de server.</p>
      <details class="admin-add">
        <summary class="btn btn-primary">+ Gebruiker toevoegen</summary>
        <form method="post" action="admin.php?tab=users" autocomplete="off" class="admin-panel">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="user_add">
          <div class="form-grid-3">
            <div class="form-group"><label class="form-label" for="new-username">Gebruikersnaam</label><input class="form-input" id="new-username" name="username" required></div>
            <div class="form-group"><label class="form-label" for="new-name">Naam</label><input class="form-input" id="new-name" name="name"></div>
            <div class="form-group"><label class="form-label" for="new-email">E-mailadres</label><input class="form-input" id="new-email" name="email" type="email"></div>
            <div class="form-group">
              <label class="form-label" for="new-role">Rol</label>
              <select class="form-select" id="new-role" name="role_id">
                <?php foreach ($roles as $r): ?>
                  <option value="<?= (int)$r['id'] ?>" <?= $r['name'] === GOV_DEFAULT_ROLE ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label class="form-label" for="new-password">Wachtwoord (optioneel)</label><input class="form-input" id="new-password" name="password" type="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>"></div>
          </div>
          <span class="form-label">Afdelingen</span>
          <div class="check-list check-list-inline">
            <?php foreach ($departments as $d): ?>
              <label><input type="checkbox" name="departments[]" value="<?= (int)$d['id'] ?>"> <?= e($d['name']) ?></label>
            <?php endforeach; ?>
          </div>
          <div class="admin-panel-actions">
            <button class="btn btn-primary" type="submit">Gebruiker toevoegen</button>
          </div>
        </form>
      </details>
    </div>

    <div class="admin-list">
      <div class="admin-list-head admin-user-grid" aria-hidden="true">
        <span>Gebruiker</span><span>E-mail</span><span>Rol</span><span>Afdelingen</span><span>Status</span><span></span>
      </div>
      <?php foreach ($users as $i => $u): $form = 'user-' . $i; ?>
        <details class="admin-item<?= $u['active'] ? '' : ' is-inactive' ?>">
          <summary class="admin-user-grid">
            <span class="admin-name">
              <strong><?= e($u['display_name']) ?></strong>
              <small><?= e($u['username']) ?><?= $u['username'] === $user['username'] ? ' · jij' : '' ?></small>
            </span>
            <span class="admin-muted"><?= $u['email'] !== '' ? e($u['email']) : '—' ?></span>
            <span><span class="tag"><?= e($u['role_name']) ?></span></span>
            <span>
              <?php foreach ($u['department_ids'] as $depId): ?><span class="tag"><?= e($depNames[$depId] ?? '?') ?></span><?php endforeach; ?>
              <?= $u['department_ids'] ? '' : '<span class="admin-muted">—</span>' ?>
            </span>
            <span>
              <span class="tag <?= $u['active'] ? 'tag-approved' : 'tag-rejected' ?>"><?= $u['active'] ? 'Actief' : 'Inactief' ?></span>
              <?php if ($u['has_2fa']): ?><span class="tag tag-approved" title="Logt in met een code uit een authenticator-app of per e-mail">2FA</span><?php endif; ?>
              <?php if ($u['has_password']): ?><span class="tag tag-pending" title="Gaat bij de volgende login vanzelf naar de server, of stel hier een nieuw wachtwoord in">Oud lokaal wachtwoord</span><?php endif; ?>
            </span>
            <span class="admin-edit-label" aria-hidden="true"></span>
          </summary>

          <div class="admin-panel">
            <div class="form-grid-3">
              <div class="form-group"><label class="form-label" for="<?= $form ?>-name">Naam</label><input class="form-input" id="<?= $form ?>-name" form="<?= $form ?>" name="name" value="<?= e($u['name']) ?>"></div>
              <div class="form-group"><label class="form-label" for="<?= $form ?>-email">E-mailadres</label><input class="form-input" id="<?= $form ?>-email" form="<?= $form ?>" name="email" type="email" value="<?= e($u['email']) ?>"></div>
              <div class="form-group">
                <label class="form-label" for="<?= $form ?>-role">Rol</label>
                <select class="form-select" id="<?= $form ?>-role" form="<?= $form ?>" name="role_id">
                  <?php foreach ($roles as $r): ?>
                    <option value="<?= (int)$r['id'] ?>" <?= (int)$r['id'] === (int)$u['role_id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group"><label class="form-label" for="<?= $form ?>-password">Nieuw wachtwoord</label><input class="form-input" id="<?= $form ?>-password" form="<?= $form ?>" name="password" type="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>" placeholder="Leeg laten = ongewijzigd"></div>
              <div class="form-group admin-check-cell">
                <label class="form-check"><input type="checkbox" form="<?= $form ?>" name="active" value="1" <?= $u['active'] ? 'checked' : '' ?>> Account actief</label>
              </div>
            </div>
            <span class="form-label">Afdelingen</span>
            <div class="check-list check-list-inline">
              <?php foreach ($departments as $d): ?>
                <label><input type="checkbox" form="<?= $form ?>" name="departments[]" value="<?= (int)$d['id'] ?>" <?= in_array((int)$d['id'], $u['department_ids'], true) ? 'checked' : '' ?>> <?= e($d['name']) ?></label>
              <?php endforeach; ?>
            </div>
            <div class="admin-panel-actions">
              <?php if ($u['has_2fa']): ?>
                <form method="post" action="admin.php?tab=users" onsubmit="return confirm('Tweestapsverificatie van <?= e($u['username']) ?> resetten? App en e-mailcode gaan uit; daarna logt hij alleen met zijn wachtwoord in, tot hij het opnieuw instelt.')">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="action" value="user_2fa_reset">
                  <input type="hidden" name="username" value="<?= e($u['username']) ?>">
                  <button class="btn btn-link-danger" type="submit">Tweestapsverificatie resetten</button>
                </form>
              <?php endif; ?>
              <?php if ($u['username'] !== $user['username']): ?>
                <form method="post" action="admin.php?tab=users" onsubmit="return confirm('Gebruiker <?= e($u['username']) ?> verwijderen?')">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="action" value="user_delete">
                  <input type="hidden" name="username" value="<?= e($u['username']) ?>">
                  <button class="btn btn-link-danger" type="submit">Gebruiker verwijderen</button>
                </form>
              <?php endif; ?>
              <form method="post" id="<?= $form ?>" action="admin.php?tab=users">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="user_save">
                <input type="hidden" name="username" value="<?= e($u['username']) ?>">
                <button class="btn btn-primary" type="submit">Opslaan</button>
              </form>
            </div>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  </section>

<?php elseif ($tab === 'departments'): ?>
  <section class="card card-flush narrow-card">
    <div class="admin-toolbar">
      <p class="form-hint">Een vertrouwelijk document kan worden opengezet voor één of meer afdelingen. Leden stel je in bij Gebruikers.</p>
      <form method="post" action="admin.php?tab=departments" class="admin-inline-add">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="dept_add">
        <input class="form-input" name="name" placeholder="Nieuwe afdeling..." required aria-label="Nieuwe afdeling">
        <button class="btn btn-primary" type="submit">+ Toevoegen</button>
      </form>
    </div>
    <table class="data-table">
      <thead><tr><th>Naam</th><th>Leden</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($departments as $d): $form = 'dept-' . (int)$d['id']; ?>
        <tr>
          <td><input class="form-input input-sm" form="<?= $form ?>" name="name" value="<?= e($d['name']) ?>" aria-label="Naam afdeling"></td>
          <td class="admin-muted"><?= (int)$d['member_count'] ?> <?= (int)$d['member_count'] === 1 ? 'lid' : 'leden' ?></td>
          <td class="row-actions">
            <form method="post" id="<?= $form ?>" action="admin.php?tab=departments">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="dept_save">
              <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
              <button class="btn btn-secondary btn-sm" type="submit">Opslaan</button>
            </form>
            <form method="post" action="admin.php?tab=departments" onsubmit="return confirm('Afdeling verwijderen?')">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="dept_delete">
              <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
              <button class="btn btn-link-danger btn-sm" type="submit">Verwijderen</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>

<?php elseif ($tab === 'roles'): ?>
  <section class="card card-flush">
    <div class="admin-toolbar">
      <details class="admin-legend">
        <summary>Wat betekenen de rechten?</summary>
        <dl>
          <?php foreach ($permissions as [$label, $text]): ?>
            <div><dt><?= e($label) ?></dt><dd><?= e($text) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </details>
      <details class="admin-add">
        <summary class="btn btn-primary">+ Rol toevoegen</summary>
        <form method="post" action="admin.php?tab=roles" class="admin-panel">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="role_add">
          <div class="form-grid-2">
            <div class="form-group"><label class="form-label" for="new-role-name">Naam</label><input class="form-input" id="new-role-name" name="name" required></div>
            <div class="form-group"><label class="form-label" for="new-role-desc">Omschrijving</label><input class="form-input" id="new-role-desc" name="description"></div>
          </div>
          <span class="form-label">Rechten</span>
          <div class="check-list check-list-inline">
            <?php foreach ($permissions as $flag => [$label, $text]): ?>
              <label title="<?= e($text) ?>"><input type="checkbox" name="<?= $flag ?>" value="1"> <?= e($label) ?></label>
            <?php endforeach; ?>
          </div>
          <div class="admin-panel-actions">
            <button class="btn btn-primary" type="submit">Rol toevoegen</button>
          </div>
        </form>
      </details>
    </div>
    <div class="table-scroll">
      <table class="data-table admin-table admin-roles">
        <thead><tr>
          <th>Rol</th><th>Omschrijving</th>
          <?php foreach ($permissions as [$label, $text]): ?><th class="center" title="<?= e($text) ?>"><?= e($label) ?></th><?php endforeach; ?>
          <th class="center">Gebruikers</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($roles as $r): $form = 'role-' . (int)$r['id']; ?>
          <tr>
            <td><input class="form-input input-sm" form="<?= $form ?>" name="name" value="<?= e($r['name']) ?>" aria-label="Rolnaam"></td>
            <td><input class="form-input input-sm admin-desc" form="<?= $form ?>" name="description" value="<?= e($r['description']) ?>" aria-label="Omschrijving"></td>
            <?php foreach ($permissions as $flag => [$label]): ?>
              <td class="center"><input type="checkbox" form="<?= $form ?>" name="<?= $flag ?>" value="1" <?= $r[$flag] ? 'checked' : '' ?> aria-label="<?= e($label) ?>"></td>
            <?php endforeach; ?>
            <td class="center admin-muted"><?= (int)$r['user_count'] ?></td>
            <td class="row-actions">
              <form method="post" id="<?= $form ?>" action="admin.php?tab=roles">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="role_save">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-secondary btn-sm" type="submit">Opslaan</button>
              </form>
              <?php if ((int)$r['user_count'] === 0): ?>
                <form method="post" action="admin.php?tab=roles" onsubmit="return confirm('Rol verwijderen?')">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="action" value="role_delete">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-link-danger btn-sm" type="submit">Verwijderen</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php elseif ($tab === 'mail'): ?>
  <section class="card">
    <h2 class="card-title">E-mails</h2>
    <p class="form-hint section-intro">Transport: <strong><?= e(MAIL_TRANSPORT) ?></strong>.
      <?= MAIL_TRANSPORT === 'log' ? 'E-mails worden niet echt verstuurd maar hier en in storage/mail bewaard. Stel MAIL_TRANSPORT en SMTP_* in via includes/config.php om echt te versturen.' : '' ?></p>
    <?php $mails = db()->query('SELECT * FROM mail_log ORDER BY id DESC LIMIT 50')->fetchAll(); ?>
    <?php if (!$mails): ?>
      <p class="empty-state">Nog geen e-mails.</p>
    <?php endif; ?>
    <?php foreach ($mails as $m): ?>
      <details class="mail-item">
        <summary>
          <span class="tag tag-<?= $m['status'] === 'mislukt' ? 'rejected' : 'approved' ?>"><?= e($m['status']) ?></span>
          <strong><?= e($m['subject']) ?></strong>
          <span class="activity-time">aan <?= e($m['recipient']) ?> · <?= e(date('d-m-Y H:i', strtotime($m['created_at']))) ?></span>
        </summary>
        <?php if ($m['error']): ?><p class="upload-status is-error"><?= e($m['error']) ?></p><?php endif; ?>
        <pre class="mail-body"><?= e($m['body']) ?></pre>
      </details>
    <?php endforeach; ?>
  </section>

<?php else:
    $filters = auditFilters($_GET);
    $total = auditCount($filters);
    $pages = max(1, (int)ceil($total / AUDIT_PER_PAGE));
    $p = min($pages, max(1, (int)($_GET['p'] ?? 1)));
    $rows = auditRows($filters, AUDIT_PER_PAGE, ($p - 1) * AUDIT_PER_PAGE);
    $grouped = [];
    foreach (auditActions() as $code => [$label, $category]) {
        $grouped[$category][$code] = $label;
    }
    // Huidige filters in een link, met andere waarden voor bijvoorbeeld de pagina of de export
    $auditUrl = function (array $extra = []) use ($filters): string {
        $query = array_filter(array_merge(['tab' => 'audit'], $filters, $extra), fn ($v) => $v !== '' && $v !== null && $v !== false);
        return 'admin.php?' . http_build_query(array_map(fn ($v) => $v === true ? '1' : $v, $query));
    };
    $first = ($p - 1) * AUDIT_PER_PAGE + 1;
?>
  <section class="card card-flush">
    <h2 class="visually-hidden">Logboek</h2>
    <form method="get" action="admin.php" class="filter-bar audit-filters">
      <input type="hidden" name="tab" value="audit">
      <div class="filter-field filter-grow">
        <label class="form-label" for="audit-q">Zoeken</label>
        <input class="form-input" type="search" id="audit-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Details, gebruiker of actie...">
      </div>
      <div class="filter-field">
        <label class="form-label" for="audit-user">Gebruiker</label>
        <select class="form-select" id="audit-user" name="user">
          <option value="">Iedereen</option>
          <?php foreach (auditUsers() as $name): ?>
            <option value="<?= e($name) ?>" <?= $filters['user'] === $name ? 'selected' : '' ?>><?= e(govDisplayName($name)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-field">
        <label class="form-label" for="audit-action">Actie</label>
        <select class="form-select" id="audit-action" name="action">
          <option value="">Alle acties</option>
          <?php foreach ($grouped as $category => $actions): ?>
            <optgroup label="<?= e($category) ?>">
              <option value="cat:<?= e($category) ?>" <?= $filters['action'] === 'cat:' . $category ? 'selected' : '' ?>>Alles in <?= e(mb_strtolower($category)) ?></option>
              <?php foreach ($actions as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $filters['action'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-field filter-narrow">
        <label class="form-label" for="audit-page">Document #</label>
        <input class="form-input" type="number" min="1" id="audit-page" name="page" value="<?= $filters['page'] ?? '' ?>">
      </div>
      <div class="filter-field">
        <label class="form-label" for="audit-from">Van</label>
        <input class="form-input" type="date" id="audit-from" name="from" value="<?= e($filters['from']) ?>">
      </div>
      <div class="filter-field">
        <label class="form-label" for="audit-to">Tot en met</label>
        <input class="form-input" type="date" id="audit-to" name="to" value="<?= e($filters['to']) ?>">
      </div>
      <label class="form-check audit-warnings">
        <input type="checkbox" name="warnings" value="1" <?= $filters['warnings'] ? 'checked' : '' ?>> Alleen waarschuwingen
      </label>
      <div class="filter-buttons">
        <button type="submit" class="btn btn-primary">Filteren</button>
        <?php if (auditHasFilters($filters)): ?>
          <a href="admin.php?tab=audit" class="btn btn-secondary">Wissen</a>
        <?php endif; ?>
      </div>
    </form>

    <div class="audit-summary">
      <span>
        <?php if ($total === 0): ?>
          Geen regels gevonden<?= auditHasFilters($filters) ? ' met deze filters' : '' ?>.
        <?php else: ?>
          <strong><?= number_format($total, 0, ',', '.') ?></strong> <?= $total === 1 ? 'regel' : 'regels' ?><?= auditHasFilters($filters) ? ' gevonden' : '' ?>
          · <?= $first ?>–<?= min($total, $first + AUDIT_PER_PAGE - 1) ?> getoond
        <?php endif; ?>
      </span>
      <?php if ($total > 0): ?>
        <a href="<?= e($auditUrl(['export' => 'csv'])) ?>" class="btn btn-secondary btn-sm">Exporteren (CSV)</a>
      <?php endif; ?>
    </div>

    <?php if ($rows): ?>
      <div class="table-scroll">
        <table class="data-table audit-table">
          <thead><tr><th>Tijd</th><th>Gebruiker</th><th>Actie</th><th>Document</th><th>Details</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $row): $warn = in_array($row['action'], AUDIT_WARNINGS, true); ?>
            <tr class="<?= $warn ? 'is-warning' : '' ?>">
              <td class="nowrap"><?= e(date('d-m-Y H:i:s', strtotime($row['created_at']))) ?></td>
              <td class="nowrap">
                <a href="<?= e($auditUrl(['user' => $row['username'], 'p' => null])) ?>" title="Alleen deze gebruiker tonen"><?= e(govDisplayName($row['username'])) ?></a>
              </td>
              <td class="nowrap">
                <span class="tag<?= $warn ? ' tag-pending' : '' ?>" title="<?= e($row['action']) ?>"><?= e(auditLabel($row['action'])) ?></span>
              </td>
              <td>
                <?php if ($row['page_id']): ?>
                  <a href="page.php?id=<?= (int)$row['page_id'] ?>">#<?= (int)$row['page_id'] ?><?= $row['page_title'] ? ' ' . e($row['page_title']) : '' ?></a>
                <?php endif; ?>
              </td>
              <td class="audit-detail"><?= e($row['detail']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Pagina's van het logboek">
        <?php if ($p > 1): ?>
          <a class="btn btn-secondary btn-sm" href="<?= e($auditUrl(['p' => $p - 1])) ?>">Vorige</a>
        <?php endif; ?>
        <span>Pagina <?= $p ?> van <?= $pages ?></span>
        <?php if ($p < $pages): ?>
          <a class="btn btn-secondary btn-sm" href="<?= e($auditUrl(['p' => $p + 1])) ?>">Volgende</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  </section>
<?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
