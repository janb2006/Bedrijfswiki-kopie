<?php
/**
 * Wiki-weergave van één document: alleen de goedgekeurde versie, alleen voor wie toegang heeft.
 * Hierheen linken de bronnen en afbeeldingen uit de AI-chat (page.php?id=12#afb-3).
 */
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/markdown.php';
require __DIR__ . '/includes/workflow.php';
require_once __DIR__ . '/includes/images.php';
requireLogin();

$user = govCurrentUser();
$id = (int)($_GET['id'] ?? 0);
$page = null;
$error = null;
try {
    $page = $id > 0 ? backendPage($id) : null;
} catch (BackendException $e) {
    $error = 'De backend is niet bereikbaar.';
}
$doc = $page !== null ? govDoc($id) : null;
$allowed = $page !== null && ($page['client'] ?? WIKI_CLIENT) === WIKI_CLIENT && govCanAccess($user, $doc);
$wiki = $allowed ? govWikiVersion($doc, $page) : null;
$review = $doc['review'] ?? null;

if ($allowed && $wiki !== null) {
    govAudit('page_viewed', $id);
}

// Link uit de AI-chat: de PDF-pagina die de chat als afbeelding liet zien, onder [Pagina N] tonen.
// Die afbeelding maakt de backend uit de PDF; in de tekst van het document staat ze niet.
$content = $wiki !== null ? mdRender($wiki['content']) : '';
$pdfPage = (int)($_GET['pdfpagina'] ?? 0);
$pdfImage = (string)($_GET['afbeelding'] ?? '');
if ($content !== '' && $pdfPage > 0 && imageBackendPath($pdfImage, $id)) {
    $content = mdAddPageFigure($content, $pdfPage, 'api/images.php?page=' . $id . '&src=' . rawurlencode($pdfImage));
}

$files = [];
if ($wiki !== null) {
    try {
        $files = backend('GET', '/pages/' . $id . '/files', null, 10) ?: [];
    } catch (BackendException $e) {
        $files = [];
    }
}

$pageTitle = $wiki['title'] ?? 'Document';
$activePage = 'data';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
<?php if ($error): ?>
  <section class="card"><p><?= e($error) ?></p></section>
<?php elseif (!$allowed): ?>
  <section class="card">
    <h1 class="card-title">Document niet beschikbaar</h1>
    <p>Dit document bestaat niet of je hebt er geen toegang toe.</p>
    <p class="form-hint"><a href="data.php">Terug naar het overzicht</a></p>
  </section>
<?php elseif ($wiki === null): ?>
  <section class="card">
    <h1 class="card-title"><?= govCanSeeDraft($user, $doc) ? e($page['title']) : 'Document niet beschikbaar' ?></h1>
    <p>Dit document is nog niet goedgekeurd en staat daarom nog niet in de wiki.</p>
    <?php if (govCanSeeDraft($user, $doc)): ?>
      <p class="form-hint">
        <?php if ($review && $review['status'] === 'pending'): ?>
          Wacht op controle door <?= e(govDisplayName($review['reviewer'])) ?>.
          <?php if ($review['reviewer'] === $user['username'] || $user['can_manage']): ?>
            <a href="review.php?id=<?= (int)$review['id'] ?>">Nu controleren</a> ·
          <?php endif; ?>
        <?php endif; ?>
        <?php if (govCanEdit($user, $doc)): ?><a href="data-edit.php?id=<?= $id ?>">Bewerken</a><?php endif; ?>
      </p>
    <?php endif; ?>
  </section>
<?php else: ?>
  <article class="card wiki-article">
    <div class="wiki-header">
      <div>
        <p class="crumbs"><a href="data.php">Documenten</a> / Wiki</p>
        <h1 class="page-title"><?= e($wiki['title']) ?></h1>
        <p class="wiki-meta">
          <?= e($wiki['author'] ?: '—') ?>
          <?php if (!empty($doc['approved_at'])): ?>
            · goedgekeurd<?= $doc['approved_by'] && $doc['approved_by'] !== 'systeem' ? ' door ' . e(govDisplayName($doc['approved_by'])) : '' ?>
            op <?= e(date('d-m-Y H:i', strtotime($doc['approved_at']))) ?>
          <?php endif; ?>
          · v<?= (int)$wiki['version'] ?>
        </p>
        <div>
          <?php if (($doc['visibility'] ?? 'all') === 'restricted'): ?>
            <span class="tag tag-restricted" title="<?= e(wfAccessLabel($doc)) ?>">Vertrouwelijk</span>
          <?php endif; ?>
          <?php foreach ($wiki['labels'] as $label): ?><span class="tag"><?= e($label) ?></span><?php endforeach; ?>
        </div>
      </div>
      <?php if (govCanEdit($user, $doc)): ?>
        <a class="btn btn-secondary" href="data-edit.php?id=<?= $id ?>">Bewerken</a>
      <?php endif; ?>
    </div>

    <?php if ($review && $review['status'] === 'pending' && govCanSeeDraft($user, $doc)): ?>
      <p class="upload-status is-info">Er staat een nieuwere versie ter controle bij <?= e(govDisplayName($review['reviewer'])) ?>. Hieronder zie je de goedgekeurde versie.</p>
    <?php endif; ?>

    <div class="wiki-content"><?= $content ?></div>

    <?php if ($files): ?>
      <div class="wiki-files">
        <strong>Bestanden</strong>
        <ul>
          <?php foreach ($files as $name): ?>
            <li><a href="api/wiki.php?r=<?= e(rawurlencode('/pages/' . $id . '/files/' . rawurlencode($name))) ?>" target="_blank"><?= e($name) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </article>
<?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
