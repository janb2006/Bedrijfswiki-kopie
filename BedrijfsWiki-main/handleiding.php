<?php
/**
 * Handleiding: staat in elke database (tabel guides, tekst uit database/handleiding.md).
 * Voor iedereen die is ingelogd, ook als de backend niet bereikbaar is.
 */
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/markdown.php';
requireLogin();

$stmt = db()->prepare('SELECT title, content, updated_at FROM guides WHERE slug = ?');
$stmt->execute(['handleiding']);
$guide = $stmt->fetch() ?: null;
if ($guide === null) {
    // Eerste bezoek: de handleiding uit database/handleiding.md in de database zetten
    dbEnsureGuide('handleiding', 'Aan de slag met de bedrijfswiki', __DIR__ . '/database/handleiding.md');
    $stmt->execute(['handleiding']);
    $guide = $stmt->fetch() ?: null;
}

$pageTitle = 'Handleiding';
$activePage = 'guide';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <?php if ($guide === null): ?>
    <section class="card"><p>De handleiding is nog niet beschikbaar.</p></section>
  <?php else: ?>
    <article class="card wiki-article guide-article">
      <div class="wiki-content"><?= mdRender((string)$guide['content']) ?></div>
    </article>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
