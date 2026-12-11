<?php
/**
 * Controle van nieuwe content. De controleur krijgt een e-mail met een link naar review.php?id=N.
 * Goedkeuren → document gepubliceerd, geïndexeerd voor de AI en zichtbaar in de wiki.
 * Afkeuren   → terug naar de auteur met een opmerking.
 */
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/workflow.php';
require __DIR__ . '/includes/markdown.php';
requireLogin();

$user = govCurrentUser();
if (!$user['can_review'] && !$user['can_manage']) {
    requirePermission('can_review');
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reviewId = (int)($_POST['review_id'] ?? 0);
    if (!csrfValid($_POST['csrf'] ?? null)) {
        $_SESSION['flash'] = ['error', 'Je sessie is verlopen. Probeer het opnieuw.'];
        header('Location: review.php?id=' . $reviewId);
        exit;
    }
    try {
        if (($_POST['action'] ?? '') === 'approve') {
            wfApprove($reviewId, $user, (int)($_POST['version'] ?? 0));
            $_SESSION['flash'] = ['success', 'Goedgekeurd. Het document staat in de wiki en is geïndexeerd voor de AI.'];
        } else {
            $mailed = wfReject($reviewId, $user, (string)($_POST['note'] ?? ''));
            $_SESSION['flash'] = ['success', 'Afgekeurd. De auteur ziet je opmerking bij het document' . ($mailed ? ' en heeft een e-mail gekregen.' : '.')];
        }
        header('Location: review.php');
    } catch (WorkflowException $e) {
        $_SESSION['flash'] = ['error', $e->getMessage()];
        header('Location: review.php?id=' . $reviewId);
    }
    exit;
}

$review = isset($_GET['id']) ? wfReview((int)$_GET['id']) : null;
$page = null;
$doc = null;
if ($review !== null) {
    if ($review['reviewer'] !== $user['username'] && !$user['can_manage']) {
        $review = null;
        $flash = ['error', 'Deze controle is niet aan jou toegewezen.'];
    } else {
        try {
            $page = backendPage((int)$review['page_id']);
        } catch (BackendException $e) {
            $flash = ['error', $e->getMessage()];
        }
        $doc = govDoc((int)$review['page_id']);
    }
}

if ($review === null) {
    $sql = "SELECT * FROM reviews WHERE status = 'pending'" . ($user['can_manage'] ? '' : ' AND reviewer = ?') . ' ORDER BY created_at';
    $stmt = db()->prepare($sql);
    $stmt->execute($user['can_manage'] ? [] : [$user['username']]);
    $pending = $stmt->fetchAll();

    $stmt = db()->prepare("SELECT * FROM reviews WHERE status IN ('approved', 'rejected') AND (reviewer = ? OR submitted_by = ?) ORDER BY decided_at DESC LIMIT 10");
    $stmt->execute([$user['username'], $user['username']]);
    $recent = $stmt->fetchAll();
}

$statusLabels = ['pending' => 'Ter controle', 'approved' => 'Goedgekeurd', 'rejected' => 'Afgekeurd', 'cancelled' => 'Vervallen'];
$pageTitle = 'Controle';
$activePage = 'review';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <header class="page-header">
    <div>
      <p class="crumbs"><?= $review === null ? 'Kwaliteit' : '<a href="review.php">Controle</a> / Document' ?></p>
      <h1 class="page-title"><?= $review === null ? 'Controle' : 'Document controleren' ?></h1>
      <p class="page-sub">Nieuwe en gewijzigde documenten komen pas in de wiki en bij de AI na goedkeuring.</p>
    </div>
  </header>

  <?php if ($flash): ?>
    <p class="upload-status is-<?= e($flash[0]) ?> page-flash"><?= e($flash[1]) ?></p>
  <?php endif; ?>

<?php if ($review === null): ?>
  <section class="card">
    <h2 class="card-title"><?= $user['can_manage'] ? 'Alle openstaande controles' : 'Ter controle bij jou' ?></h2>
    <?php if (!$pending): ?>
      <p class="empty-state">Er staat niets ter controle.</p>
    <?php else: ?>
      <table class="data-table">
        <thead><tr><th>Document</th><th>Ingediend door</th><th>Controleur</th><th>Datum</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($pending as $r): ?>
            <tr>
              <td><a href="review.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a> <span class="tag">v<?= (int)$r['version'] ?></span></td>
              <td><?= e(govDisplayName($r['submitted_by'])) ?></td>
              <td><?= e(govDisplayName($r['reviewer'])) ?></td>
              <td><?= e(date('d-m-Y H:i', strtotime($r['created_at']))) ?></td>
              <td><a class="link-edit" href="review.php?id=<?= (int)$r['id'] ?>">Controleren</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>

  <?php if ($recent): ?>
    <section class="card section-gap">
      <h2 class="card-title">Recent afgerond</h2>
      <table class="data-table">
        <thead><tr><th>Document</th><th>Resultaat</th><th>Controleur</th><th>Opmerking</th><th>Datum</th></tr></thead>
        <tbody>
          <?php foreach ($recent as $r): ?>
            <tr>
              <td><a href="page.php?id=<?= (int)$r['page_id'] ?>"><?= e($r['title']) ?></a></td>
              <td><span class="tag tag-<?= e($r['status']) ?>"><?= e($statusLabels[$r['status']]) ?></span></td>
              <td><?= e(govDisplayName($r['reviewer'])) ?></td>
              <td><?= e(mb_strimwidth((string)$r['note'], 0, 80, '…')) ?></td>
              <td><?= e(date('d-m-Y H:i', strtotime((string)$r['decided_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  <?php endif; ?>

<?php else: ?>
  <div class="layout-side">
    <section class="card">
      <?php if ($page === null): ?>
        <p>Het document bestaat niet meer.</p>
      <?php else: ?>
        <h2 class="card-title"><?= e($page['title']) ?></h2>
        <?php if ((int)$page['version'] !== (int)$review['version'] && $review['status'] === 'pending'): ?>
          <p class="upload-status is-error">Het document is gewijzigd (nu v<?= (int)$page['version'] ?>, ingediend v<?= (int)$review['version'] ?>). Wacht tot de auteur opnieuw opslaat of ververs de pagina.</p>
        <?php endif; ?>
        <div class="wiki-content review-content"><?= mdRender((string)$page['content']) ?></div>
      <?php endif; ?>
    </section>

    <aside class="card">
      <h2 class="card-title">Controle</h2>
      <div class="meta-field">
        <div class="meta-label">Status</div>
        <div class="meta-value"><span class="tag tag-<?= e($review['status']) ?>"><?= e($statusLabels[$review['status']]) ?></span></div>
      </div>
      <div class="meta-field">
        <div class="meta-label">Ingediend door</div>
        <div class="meta-value"><?= e(govDisplayName($review['submitted_by'])) ?> · v<?= (int)$review['version'] ?></div>
      </div>
      <div class="meta-field">
        <div class="meta-label">Controleur</div>
        <div class="meta-value"><?= e(govDisplayName($review['reviewer'])) ?></div>
      </div>
      <div class="meta-field">
        <div class="meta-label">Toegang na goedkeuring</div>
        <div class="meta-value"><?= e(wfAccessLabel($doc)) ?></div>
      </div>
      <?php if ($doc && $doc['approved_at']): ?>
        <div class="meta-field">
          <div class="meta-label">Huidige versie in de wiki</div>
          <div class="meta-value">v<?= (int)$doc['approved_version'] ?> · <a href="page.php?id=<?= (int)$review['page_id'] ?>" target="_blank">bekijken</a></div>
        </div>
      <?php endif; ?>

      <div class="meta-field">
        <div class="meta-label">DLP-controle</div>
        <?php if (empty($doc['dlp_findings'])): ?>
          <div class="meta-value">Geen gevoelige gegevens gevonden.</div>
        <?php else: ?>
          <ul class="dlp-list">
            <?php foreach ($doc['dlp_findings'] as $f): ?>
              <li class="dlp-<?= e($f['severity']) ?>"><?= e($f['label']) ?> (<?= (int)$f['count'] ?>×) <small><?= e(implode(', ', $f['samples'])) ?></small></li>
            <?php endforeach; ?>
          </ul>
          <?php if ($doc['dlp_ack_by']): ?>
            <p class="form-hint">De auteur heeft bevestigd dat deze gegevens gedeeld mogen worden.</p>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <?php if ($review['status'] === 'rejected' && $review['note']): ?>
        <div class="meta-field">
          <div class="meta-label">Opmerking</div>
          <div class="meta-value"><?= nl2br(e($review['note'])) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($page !== null && wfCanDecide($user, $review)): ?>
        <form method="post" class="review-form">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="review_id" value="<?= (int)$review['id'] ?>">
          <input type="hidden" name="version" value="<?= (int)$page['version'] ?>">
          <button type="submit" name="action" value="approve" class="btn btn-success btn-block">Goedkeuren en publiceren</button>
          <p class="form-hint">Het document wordt geïndexeerd voor de AI en zichtbaar in de wiki.</p>
          <label class="form-label review-note-label" for="note">Opmerking bij afkeuren</label>
          <textarea class="form-textarea review-note" id="note" name="note" placeholder="Wat klopt er niet?"></textarea>
          <button type="submit" name="action" value="reject" class="btn btn-danger btn-block">Afkeuren</button>
        </form>
      <?php elseif ($review['status'] === 'pending' && $review['submitted_by'] === $user['username'] && !GOV_ALLOW_SELF_REVIEW): ?>
        <p class="form-hint">Je hebt deze inhoud zelf ingediend. Een andere controleur moet hem goedkeuren.</p>
      <?php endif; ?>
    </aside>
  </div>
<?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
