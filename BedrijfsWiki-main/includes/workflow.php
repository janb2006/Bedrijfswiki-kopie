<?php
/**
 * Controle-workflow: ter controle aanbieden → controleur keurt goed (publiceren + indexeren voor de AI)
 * of keurt af (terug naar de auteur). Elke stap stuurt een e-mail en komt in het logboek.
 */

require_once __DIR__ . '/governance.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/dlp.php';

class WorkflowException extends RuntimeException
{
}

/**
 * Biedt de huidige versie van een pagina aan bij een controleur.
 * Is er al een openstaande controle, dan wordt die bijgewerkt; alleen een nieuwe
 * of andere controleur krijgt een e-mail.
 *
 * @return string melding voor de auteur
 */
function wfSubmit(array $page, array $submitter, string $reviewerName): string
{
    $reviewer = govFindUser($reviewerName);
    if ($reviewer === null || !$reviewer['active'] || !$reviewer['can_review']) {
        throw new WorkflowException('Kies een geldige controleur.');
    }
    if (!GOV_ALLOW_SELF_REVIEW && $reviewer['username'] === $submitter['username']) {
        throw new WorkflowException('Je kunt je eigen inhoud niet goedkeuren. Kies een andere controleur.');
    }

    $pageId = (int)$page['id'];
    $doc = govDoc($pageId);
    $current = $doc['review'] ?? null;
    $notify = true;

    if ($current !== null && $current['status'] === 'pending') {
        $notify = $current['reviewer'] !== $reviewer['username'];
        db()->prepare('UPDATE reviews SET version = ?, title = ?, submitted_by = ?, reviewer = ?, created_at = NOW() WHERE id = ?')
            ->execute([(int)$page['version'], (string)$page['title'], $submitter['username'], $reviewer['username'], $current['id']]);
        $reviewId = (int)$current['id'];
    } else {
        db()->prepare('INSERT INTO reviews (page_id, version, title, submitted_by, reviewer) VALUES (?, ?, ?, ?, ?)')
            ->execute([$pageId, (int)$page['version'], (string)$page['title'], $submitter['username'], $reviewer['username']]);
        $reviewId = (int)db()->lastInsertId();
    }
    govAudit('review_requested', $pageId, 'v' . $page['version'] . ' bij ' . $reviewer['username']);

    $notice = 'Opgeslagen en ter controle aangeboden bij ' . $reviewer['display_name'] . '.';
    if (!$notify) {
        return $notice . ' Er stond al een controle open bij deze controleur; de nieuwe versie vervangt die.';
    }

    $doc = govDoc($pageId);
    $findings = $doc['dlp_findings'] ?? [];
    $body = 'Hallo ' . $reviewer['display_name'] . ",\n\n"
        . $submitter['display_name'] . " heeft nieuwe content gepubliceerd in de bedrijfswiki die gecontroleerd moet worden.\n\n"
        . 'Document: ' . $page['title'] . "\n"
        . 'Versie: v' . $page['version'] . "\n"
        . 'Toegang: ' . wfAccessLabel($doc) . "\n";
    if ($findings) {
        $body .= "\nLet op, de DLP-controle vond mogelijk gevoelige gegevens:\n" . dlpSummary($findings) . "\n";
    }
    $body .= "\nControleer de inhoud via:\n" . appBaseUrl() . '/review.php?id=' . $reviewId . "\n\n"
        . "Klopt de inhoud, keur het document dan goed. Het wordt daarna geïndexeerd voor de AI en beschikbaar gemaakt in de wiki.\n";

    if (sendMail($reviewer['email'], 'Nieuwe content ter controle: ' . $page['title'], $body)) {
        return $notice . (MAIL_TRANSPORT === 'log' ? ' De e-mail staat in Beheer → E-mails (MAIL_TRANSPORT = log).' : ' Er is een e-mail verstuurd.');
    }
    return $notice . ' Let op: de e-mail kon niet worden verstuurd'
        . ($reviewer['email'] === '' ? ' (de controleur heeft geen e-mailadres)' : '')
        . '. De controleur ziet het document wel onder Controle.';
}

function wfAccessLabel(?array $doc): string
{
    if ($doc === null || $doc['visibility'] !== 'restricted') {
        return 'Intern (alle medewerkers)';
    }
    $parts = [];
    if ($doc['departments']) {
        $in = implode(',', array_map('intval', $doc['departments']));
        $names = db()->query("SELECT name FROM departments WHERE id IN ($in) ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
        $parts[] = 'afdelingen ' . implode(', ', $names);
    }
    if ($doc['users']) {
        $parts[] = 'gebruikers ' . implode(', ', array_map('govDisplayName', $doc['users']));
    }
    return 'Vertrouwelijk — ' . ($parts ? implode('; ', $parts) : 'alleen de eigenaar');
}

function wfReview(int $reviewId): ?array
{
    $stmt = db()->prepare('SELECT * FROM reviews WHERE id = ?');
    $stmt->execute([$reviewId]);
    return $stmt->fetch() ?: null;
}

/**
 * Mag $user deze controle afronden? De toegewezen controleur of een beheerder,
 * maar nooit degene die de inhoud heeft ingediend (tenzij GOV_ALLOW_SELF_REVIEW).
 */
function wfCanDecide(array $user, array $review): bool
{
    if ($review['status'] !== 'pending') {
        return false;
    }
    if (!GOV_ALLOW_SELF_REVIEW && $review['submitted_by'] === $user['username']) {
        return false;
    }
    return ($review['reviewer'] === $user['username'] && $user['can_review']) || $user['can_manage'];
}

/**
 * Goedkeuren: publiceren in de backend, indexeren voor de AI en de goedgekeurde versie
 * bewaren voor de wiki. $version is de versie die de controleur heeft gezien.
 */
function wfApprove(int $reviewId, array $user, int $version): void
{
    $review = wfReview($reviewId);
    if ($review === null || !wfCanDecide($user, $review)) {
        throw new WorkflowException('Je kunt deze controle niet afronden.');
    }
    $pageId = (int)$review['page_id'];
    $page = backendPage($pageId);
    if ($page === null) {
        throw new WorkflowException('Het document bestaat niet meer.');
    }
    if ((int)$page['version'] !== $version || (int)$review['version'] !== $version) {
        throw new WorkflowException('Het document is gewijzigd nadat je het opende. Ververs de pagina en controleer de nieuwe versie.');
    }

    $page = wfPublish($page, $user);
    db()->prepare("UPDATE reviews SET status = 'approved', decided_at = NOW() WHERE id = ?")->execute([$reviewId]);
    govAudit('review_approved', $pageId, 'v' . $version . ' gepubliceerd en geïndexeerd');

    wfNotifySubmitter($review, $user, 'Goedgekeurd: ' . $page['title'],
        'is goedgekeurd door ' . $user['display_name'] . ". Het document staat nu in de wiki en is geïndexeerd voor de AI.\n\n"
        . 'Bekijk het document: ' . appBaseUrl() . '/page.php?id=' . $pageId . "\n");
}

/**
 * Publiceren in de backend, indexeren voor de AI en de goedgekeurde versie bewaren voor de wiki.
 * Gebruikt bij goedkeuren en bij direct publiceren zonder controleur.
 */
function wfPublish(array $page, array $user): array
{
    $pageId = (int)$page['id'];
    try {
        $page = backend('PUT', '/pages/' . $pageId, ['status' => 'published']);
        backend('POST', '/pages/' . $pageId . '/index', null, 120);
    } catch (BackendException $e) {
        throw new WorkflowException('Publiceren of indexeren is mislukt: ' . $e->getMessage());
    }

    govEnsureDoc($page);
    govSaveApproved($page);
    db()->prepare('UPDATE documents SET approved_version = ?, approved_by = ?, approved_at = NOW() WHERE page_id = ?')
        ->execute([(int)$page['version'], $user['username'], $pageId]);
    return $page;
}

/**
 * Publiceren zonder controleur (rol met "Geen controle"). Een openstaande controle voor dit document vervalt.
 *
 * @return string melding voor de auteur
 */
function wfPublishDirect(array $page, array $user): string
{
    if (!$user['can_publish']) {
        throw new WorkflowException('Je rol mag niet zonder controleur publiceren. Kies een controleur.');
    }
    $pageId = (int)$page['id'];
    $page = wfPublish($page, $user);
    db()->prepare("UPDATE reviews SET status = 'cancelled', note = ?, decided_at = NOW() WHERE page_id = ? AND status = 'pending'")
        ->execute(['Direct gepubliceerd door ' . $user['display_name'] . ' (geen controle nodig).', $pageId]);
    govAudit('published_without_review', $pageId, 'v' . $page['version'] . ' gepubliceerd en geïndexeerd zonder controle');
    return 'Opgeslagen en gepubliceerd. Het document staat in de wiki en is geïndexeerd voor de AI.';
}

/**
 * @return bool true als de auteur een e-mail heeft gekregen
 */
function wfReject(int $reviewId, array $user, string $note): bool
{
    $review = wfReview($reviewId);
    if ($review === null || !wfCanDecide($user, $review)) {
        throw new WorkflowException('Je kunt deze controle niet afronden.');
    }
    $note = trim($note);
    if ($note === '') {
        throw new WorkflowException('Schrijf kort waarom de inhoud niet klopt, zodat de auteur het kan aanpassen.');
    }
    db()->prepare("UPDATE reviews SET status = 'rejected', note = ?, decided_at = NOW() WHERE id = ?")
        ->execute([mb_substr($note, 0, 2000), $reviewId]);
    govAudit('review_rejected', (int)$review['page_id'], mb_substr($note, 0, 200));

    return wfNotifySubmitter($review, $user, 'Afgekeurd: ' . $review['title'],
        'is afgekeurd door ' . $user['display_name'] . ".\n\nOpmerking:\n" . $note . "\n\n"
        . 'Pas het document aan en sla het opnieuw op: ' . appBaseUrl() . '/data-edit.php?id=' . (int)$review['page_id'] . "\n");
}

function wfNotifySubmitter(array $review, array $decidedBy, string $subject, string $text): bool
{
    $submitter = govFindUser($review['submitted_by']);
    if ($submitter === null || $submitter['email'] === '') {
        return false;
    }
    return sendMail($submitter['email'], $subject,
        'Hallo ' . $submitter['display_name'] . ",\n\nJe document \"" . $review['title'] . '" (v' . $review['version'] . ') ' . $text);
}

/**
 * Aantal openstaande controles voor de navigatie.
 */
function wfPendingCount(array $user): int
{
    if ($user['can_manage']) {
        return (int)db()->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
    }
    $stmt = db()->prepare("SELECT COUNT(*) FROM reviews WHERE status = 'pending' AND reviewer = ?");
    $stmt->execute([$user['username']]);
    return (int)$stmt->fetchColumn();
}
