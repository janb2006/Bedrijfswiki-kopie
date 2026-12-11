<?php
require __DIR__ . '/includes/auth.php';
requireLogin();
$user = govCurrentUser();

$pageTitle = 'Documenten';
$activePage = 'data';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <header class="page-header">
    <div>
      <p class="crumbs">Werkruimte</p>
      <h1 class="page-title">Documenten</h1>
      <p class="page-sub">Alle documenten waar je toegang toe hebt. Klik op een titel om hem te openen.</p>
    </div>
    <?php if ($user['can_edit']): ?>
      <div class="page-actions">
        <a href="data-edit.php" class="btn btn-primary">+ Nieuw document</a>
      </div>
    <?php endif; ?>
  </header>

  <section class="card card-flush documents-card">
    <form id="filter-form" class="filter-bar">
      <div class="filter-field filter-grow">
        <label class="form-label" for="filter-title">Titel</label>
        <input class="form-input" type="text" id="filter-title" name="title" placeholder="Zoek op titel..." value="">
      </div>
      <div class="filter-field">
        <label class="form-label" for="filter-label">Label</label>
        <select class="form-select" id="filter-label" name="label">
          <option value="">Alle labels</option>
        </select>
      </div>
      <div class="filter-field">
        <label class="form-label" for="filter-date">Datum</label>
        <input class="form-input" type="date" id="filter-date" name="date" value="">
      </div>
      <div class="filter-field">
        <label class="form-label" for="filter-user">Toegevoegd door</label>
        <input class="form-input" type="text" id="filter-user" name="user" placeholder="Gebruikersnaam..." value="">
      </div>
      <button type="submit" class="btn btn-secondary">Filteren</button>
    </form>

    <div class="table-scroll">
      <table class="data-table">
        <thead>
          <tr>
            <th>Titel</th>
            <th>Labels en status</th>
            <th>Laatst bewerkt door</th>
            <th>Datum</th>
            <th class="col-actions"></th>
          </tr>
        </thead>
        <tbody id="documents-body">
          <!-- Rows are rendered here when data is available -->
        </tbody>
      </table>
      <p class="empty-state table-empty" id="documents-empty" hidden>Geen documenten gevonden.<?= $user['can_edit'] ? ' Klik op “+ Nieuw document” om te beginnen.' : '' ?></p>
    </div>
  </section>
</main>

<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
