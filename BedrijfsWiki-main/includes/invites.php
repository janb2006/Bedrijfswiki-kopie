<?php
/**
 * Uitnodigingen voor collega's. Alleen de eigenaar registreert het bedrijf (register.php);
 * collega's komen erbij via een link die een beheerder maakt in Beheer → Gebruikers.
 * Met de link (join.php?code=...) maakt iemand zelf een account, met de rol en afdelingen
 * uit de uitnodiging. Een link is voor één persoon of voor een groep (bijvoorbeeld een demo).
 */

require_once __DIR__ . '/governance.php';
require_once __DIR__ . '/mailer.php';

const INVITE_DAYS = [1 => '1 dag', 7 => '7 dagen', 30 => '30 dagen'];

function inviteUrl(string $token): string
{
    return appBaseUrl() . '/join.php?code=' . $token;
}

/**
 * Maakt een uitnodiging. Met een e-mailadres en voor één persoon wordt de link ook gemaild.
 *
 * @return array{token: string, mailed: bool, email: string}
 */
function inviteCreate(array $in, array $by): array
{
    $email = trim((string)($in['email'] ?? ''));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Ongeldig e-mailadres: ' . $email);
    }
    $stmt = db()->prepare('SELECT id, name FROM roles WHERE id = ?');
    $stmt->execute([(int)($in['role_id'] ?? 0)]);
    $role = $stmt->fetch() ?: throw new RuntimeException('Kies een rol voor de uitnodiging.');

    $known = array_map('intval', array_column(govDepartments(), 'id'));
    $departments = array_values(array_intersect(array_unique(array_map('intval', (array)($in['departments'] ?? []))), $known));
    $days = isset(INVITE_DAYS[(int)($in['days'] ?? 0)]) ? (int)$in['days'] : 7;
    $maxUses = ($in['uses'] ?? 'one') === 'many' ? null : 1;

    $token = bin2hex(random_bytes(16));
    $expires = (new DateTimeImmutable('now'))->modify('+' . $days . ' days')->format('Y-m-d H:i:s');
    db()->prepare('INSERT INTO invites (token, email, role_id, departments, max_uses, expires_at, created_by)
                   VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$token, $email, (int)$role['id'], implode(',', $departments), $maxUses, $expires, $by['username']]);
    govAudit('invite_created', null, ($email !== '' ? $email : 'link') . ', rol ' . $role['name']
        . ($maxUses === null ? ', meerdere personen' : '') . ', ' . INVITE_DAYS[$days]);

    $mailed = false;
    if ($email !== '' && $maxUses === 1) {
        $company = companyDisplayName();
        $mailed = sendMail($email, 'Uitnodiging voor de bedrijfswiki van ' . $company,
            "Hallo,\n\n" . $by['display_name'] . ' nodigt je uit voor de bedrijfswiki van ' . $company . ".\n\n"
            . "Maak je account aan via deze link:\n" . inviteUrl($token) . "\n\n"
            . 'De link is ' . INVITE_DAYS[$days] . " geldig.\n");
    }
    return ['token' => $token, 'mailed' => $mailed, 'email' => $email];
}

function companyDisplayName(): string
{
    $stmt = db()->prepare("SELECT value FROM settings WHERE name = 'company_name'");
    $stmt->execute();
    return (string)$stmt->fetchColumn() ?: 'je bedrijf';
}

/**
 * Zoekt een uitnodiging. 'valid' zegt of hij nog gebruikt kan worden, 'reason' waarom niet.
 */
function inviteFind(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }
    $stmt = db()->prepare('SELECT i.*, r.name AS role_name, CAST(i.expires_at < LOCALTIMESTAMP AS integer) AS expired
                           FROM invites i JOIN roles r ON r.id = i.role_id WHERE i.token = ?');
    $stmt->execute([$token]);
    $invite = $stmt->fetch();
    if (!$invite) {
        return null;
    }
    $invite['department_ids'] = array_values(array_filter(array_map('intval', explode(',', (string)$invite['departments']))));
    $reason = match (true) {
        (bool)$invite['revoked']                                                  => 'Deze uitnodiging is ingetrokken.',
        (bool)$invite['expired']                                                  => 'Deze uitnodiging is verlopen.',
        $invite['max_uses'] !== null && (int)$invite['uses'] >= (int)$invite['max_uses'] => 'Deze uitnodiging is al gebruikt.',
        default                                                                   => null,
    };
    $invite['valid'] = $reason === null;
    $invite['reason'] = $reason;
    return $invite;
}

/**
 * Account aanmaken met een uitnodiging. Gooit RuntimeException met een melding voor de gebruiker.
 *
 * @return string gebruikersnaam
 */
function inviteAccept(string $token, array $in): string
{
    $name = mb_substr(trim((string)($in['name'] ?? '')), 0, 150);
    $username = trim((string)($in['username'] ?? ''));
    $email = trim((string)($in['email'] ?? ''));
    $password = (string)($in['password'] ?? '');

    if ($name === '') {
        throw new RuntimeException('Vul je naam in.');
    }
    if (!preg_match('/^[A-Za-z0-9._@\-]{2,100}$/', $username)) {
        throw new RuntimeException('Gebruikersnaam: 2 tot 100 tekens, alleen letters, cijfers en . _ @ -');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Vul een geldig e-mailadres in.');
    }
    if (($tooShort = passwordTooShort($password)) !== null) {
        throw new RuntimeException($tooShort);
    }
    if ($password !== (string)($in['password_repeat'] ?? '')) {
        throw new RuntimeException('De wachtwoorden zijn niet hetzelfde.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Opnieuw controleren met een slot op de uitnodiging: twee mensen tegelijk met een eenmalige link kan niet
        $stmt = $pdo->prepare('SELECT token FROM invites WHERE token = ? FOR UPDATE');
        $stmt->execute([$token]);
        $invite = inviteFind($token);
        if ($invite === null || !$invite['valid']) {
            throw new RuntimeException($invite['reason'] ?? 'Deze uitnodiging bestaat niet.');
        }
        if ($invite['email'] !== '' && strcasecmp($invite['email'], $email) !== 0) {
            throw new RuntimeException('Deze uitnodiging is voor ' . $invite['email'] . '.');
        }
        if (govFindUser($username) !== null) {
            throw new RuntimeException('Deze gebruikersnaam bestaat al. Kies een andere.');
        }
        // Eén e-mailadres per account, anders werkt inloggen met e-mail niet eenduidig
        $taken = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $taken->execute([$email]);
        if ((int)$taken->fetchColumn() > 0) {
            throw new RuntimeException('Dit e-mailadres hoort al bij een account. Log in, of gebruik een ander e-mailadres.');
        }

        // Het wachtwoord staat alleen op de server: daar een nieuw account (bestaat de naam al, dan een fout)
        backendCreateUser($username, $password, $name, $email);
        $pdo->prepare('INSERT INTO users (username, name, email, role_id, active) VALUES (?, ?, ?, ?, 1)')
            ->execute([$username, $name, $email, (int)$invite['role_id']]);
        $add = $pdo->prepare('INSERT INTO user_departments (username, department_id) SELECT CAST(? AS text), id FROM departments WHERE id = ?
                              ON CONFLICT DO NOTHING');
        foreach ($invite['department_ids'] as $depId) {
            $add->execute([$username, $depId]);
        }
        $pdo->prepare('UPDATE invites SET uses = uses + 1 WHERE id = ?')->execute([(int)$invite['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    govAudit('invite_used', null, 'Uitnodiging ' . (int)$invite['id'] . ', rol ' . $invite['role_name'], $username);
    return $username;
}

function inviteRevoke(int $id): void
{
    db()->prepare('UPDATE invites SET revoked = 1 WHERE id = ?')->execute([$id]);
    govAudit('invite_revoked', null, 'Uitnodiging ' . $id);
}

/**
 * Uitnodigingen voor Beheer: open eerst, daarna de laatste 20 verlopen, gebruikte of ingetrokken.
 */
function inviteList(): array
{
    $rows = db()->query('SELECT i.*, r.name AS role_name, CAST(i.expires_at < LOCALTIMESTAMP AS integer) AS expired
                         FROM invites i JOIN roles r ON r.id = i.role_id ORDER BY i.id DESC LIMIT 60')->fetchAll();
    $open = [];
    $closed = [];
    foreach ($rows as $row) {
        $row['department_ids'] = array_values(array_filter(array_map('intval', explode(',', (string)$row['departments']))));
        $used = $row['max_uses'] !== null && (int)$row['uses'] >= (int)$row['max_uses'];
        $row['status'] = $row['revoked'] ? 'Ingetrokken' : ($row['expired'] ? 'Verlopen' : ($used ? 'Gebruikt' : 'Open'));
        if ($row['status'] === 'Open') {
            $open[] = $row;
        } elseif (count($closed) < 20) {
            $closed[] = $row;
        }
    }
    return array_merge($open, $closed);
}
