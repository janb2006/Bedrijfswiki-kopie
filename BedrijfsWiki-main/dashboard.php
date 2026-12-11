<?php
require __DIR__ . '/includes/auth.php';
requireLogin();
$user = govCurrentUser();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <header class="page-header">
    <div>
      <p class="crumbs">Werkruimte</p>
      <h1 class="page-title">Dashboard</h1>
      <p class="page-sub">Welkom, <?= e($user['display_name']) ?>. Een overzicht van wat er in de wiki gebeurt.</p>
    </div>
    <div class="page-actions">
      <a href="ai-chat.php" class="btn btn-secondary">Vraag het de AI</a>
      <?php if ($user['can_edit']): ?>
        <a href="data-edit.php" class="btn btn-primary">+ Nieuw document</a>
      <?php endif; ?>
    </div>
  </header>

  <div class="stats-row">
    <div class="stat">
      <div class="stat-label">Documenten</div>
      <div class="stat-value" id="stat-documents"><span class="skeleton skeleton-num" data-skeleton></span></div>
    </div>
    <div class="stat">
      <div class="stat-label">Actieve gebruikers</div>
      <div class="stat-value" id="stat-users"><span class="skeleton skeleton-num" data-skeleton></span></div>
    </div>
    <div class="stat">
      <div class="stat-label">Labels</div>
      <div class="stat-value" id="stat-labels"><span class="skeleton skeleton-num" data-skeleton></span></div>
    </div>
  </div>

  <div class="dashboard-grid">
    <section class="card">
      <h2 class="card-title">Recente activiteit</h2>
      <ul class="activity-list" id="activity-list">
        <!-- Activity items go here -->
      </ul>
      <p class="empty-state" id="activity-empty" hidden>Nog geen activiteiten.</p>
    </section>

    <section class="card">
      <h2 class="card-title">Belangrijke documenten</h2>
      <ul class="doc-list" id="important-docs">
        <!-- Important document links go here -->
      </ul>
      <p class="empty-state" id="docs-empty" hidden>Nog geen belangrijke documenten.</p>
    </section>
  </div>
</main>

<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
