<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/pdf-storage.php';
$user = requirePermission('can_edit');

$pageTitle = 'Document bewerken';
$activePage = 'data';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <header class="page-header">
    <div>
      <p class="crumbs"><a href="data.php">Documenten</a> / Bewerken</p>
      <h1 class="page-title">Document bewerken</h1>
      <?php if ($user['can_publish']): ?>
        <p class="page-sub">Je rol mag direct publiceren, tenzij je bij "Toegang en controle" een controleur kiest.</p>
      <?php else: ?>
        <p class="page-sub">Na opslaan gaat het document naar de gekozen controleur. Pas na goedkeuring komt het in de wiki.</p>
      <?php endif; ?>
    </div>
    <div class="page-actions">
      <button type="button" class="btn btn-secondary" data-cancel="data.php">Annuleren</button>
      <button type="submit" class="btn btn-primary" form="edit-form"><?= $user['can_publish'] ? 'Opslaan' : 'Opslaan en ter controle' ?></button>
    </div>
  </header>

  <div class="layout-side">
    <div class="stack">
      <section class="card">
        <h2 class="card-title">Inhoud</h2>
        <form id="edit-form">
          <div class="form-group">
            <label class="form-label" for="doc-title">Titel</label>
            <input class="form-input title-input" type="text" id="doc-title" name="title" value="" placeholder="Naam van het document">
          </div>

          <div class="form-group">
            <label class="form-label" for="doc-content">Tekst</label>
            <div class="editor">
              <div class="editor-toolbar" role="toolbar" aria-label="Tekstopmaak">
                <button type="button" class="toolbar-btn" title="Vet" data-cmd="bold"><b>B</b></button>
                <button type="button" class="toolbar-btn" title="Cursief" data-cmd="italic"><i>I</i></button>
                <button type="button" class="toolbar-btn" title="Onderstrepen" data-cmd="underline"><u>U</u></button>
                <span class="toolbar-sep" aria-hidden="true"></span>
                <button type="button" class="toolbar-btn" title="Opsomming" data-cmd="insertUnorderedList">Lijst</button>
                <button type="button" class="toolbar-btn" title="Genummerde lijst" data-cmd="insertOrderedList">1. 2. 3.</button>
                <span class="toolbar-sep" aria-hidden="true"></span>
                <button type="button" class="toolbar-btn" title="Link" data-cmd="createLink">Link</button>
                <button type="button" class="toolbar-btn" title="Afbeelding uploaden" data-cmd="insertImage">Afbeelding</button>
              </div>
              <textarea class="form-textarea" id="doc-content" name="content" placeholder="Schrijf hier de inhoud. Opmaak met Markdown, bijvoorbeeld **vet** of - lijst."></textarea>
            </div>
          </div>
        </form>
        <input type="file" id="image-input" accept="image/png,image/jpeg,image/gif,image/webp" hidden>
      </section>

      <section class="card">
        <h2 class="card-title">Bijlagen en PDF</h2>
        <div class="attach-row">
          <div>
            <strong>Bestand toevoegen</strong>
            <p class="form-hint">Wordt als bijlage bij het document bewaard.</p>
          </div>
          <button type="button" class="btn btn-secondary" id="add-file-btn">+ Bestand kiezen</button>
          <input type="file" id="file-input" hidden>
        </div>

        <form class="pdf-upload" id="pdf-upload-form" method="post" action="api/upload-pdf.php" enctype="multipart/form-data" data-max-bytes="<?= (int)PDF_MAX_BYTES ?>">
          <label class="form-label" for="pdf-input">PDF inlezen</label>
          <div class="pdf-upload-row">
            <input class="form-input" type="file" id="pdf-input" name="pdf" accept="application/pdf,.pdf" required>
            <button type="submit" class="btn btn-secondary" id="upload-pdf-btn">Uploaden</button>
          </div>
          <p class="form-hint">Maximaal <?= htmlspecialchars(pdfMaxLabel()) ?>. De tekst en pagina's met afbeeldingen komen in dit document en gaan mee ter controle.</p>
          <p class="upload-status" id="upload-status" role="status" hidden></p>
        </form>
      </section>
    </div>

    <aside class="stack">
      <section class="card">
        <h2 class="card-title">Status</h2>
        <dl class="meta-list">
          <div class="meta-field">
            <dt class="meta-label">Controle</dt>
            <dd class="meta-value is-empty" id="meta-review">Nog niet ter controle aangeboden</dd>
          </div>
          <div class="meta-field">
            <dt class="meta-label">Versie</dt>
            <dd class="meta-value is-empty" id="meta-version">—</dd>
          </div>
        </dl>
      </section>

      <section class="card">
        <h2 class="card-title">Toegang en controle</h2>
        <fieldset class="governance-box" id="governance-box">
          <legend class="visually-hidden">Toegang en controle</legend>
          <span class="form-label">Vertrouwelijkheid</span>
          <label class="form-check"><input type="radio" name="visibility" value="all" checked> Intern: alle medewerkers</label>
          <label class="form-check"><input type="radio" name="visibility" value="restricted"> Vertrouwelijk: alleen gekozen afdelingen en gebruikers</label>
          <div id="access-pickers" hidden>
            <span class="form-label">Afdelingen</span>
            <div class="check-list check-list-box" id="access-departments"></div>
            <span class="form-label">Gebruikers</span>
            <div class="check-list check-list-box" id="access-users"></div>
            <p class="form-hint">Jij (eigenaar), de controleur en beheerders houden altijd toegang. De AI geeft andere gebruikers geen antwoord uit dit document.</p>
          </div>
          <p class="form-hint" id="access-locked" hidden>Alleen de eigenaar of een beheerder kan de toegang wijzigen.</p>

          <label class="form-label reviewer-label" for="doc-reviewer">Controleur</label>
          <select class="form-select" id="doc-reviewer"></select>
          <p class="form-hint" id="reviewer-hint">Krijgt een e-mail en moet de inhoud goedkeuren. Daarna komt het document in de wiki en wordt het geïndexeerd voor de AI.</p>
        </fieldset>
      </section>

      <section class="card">
        <h2 class="card-title">Labels</h2>
        <div class="labels-list" id="labels-list"></div>
        <form id="label-form">
          <input class="form-input" type="text" id="new-label" placeholder="Label toevoegen en Enter..." value="">
        </form>
      </section>

      <section class="card">
        <h2 class="card-title">Details</h2>
        <dl class="meta-list">
          <div class="meta-field">
            <dt class="meta-label">Gemaakt door</dt>
            <dd class="meta-value is-empty" id="meta-created-by">—</dd>
          </div>
          <div class="meta-field">
            <dt class="meta-label">Laatst bewerkt door</dt>
            <dd class="meta-value is-empty" id="meta-edited-by">—</dd>
          </div>
          <div class="meta-field">
            <dt class="meta-label">Aangemaakt op</dt>
            <dd class="meta-value is-empty" id="meta-created-at">—</dd>
          </div>
          <div class="meta-field">
            <dt class="meta-label">Grootte</dt>
            <dd class="meta-value is-empty" id="meta-filesize">—</dd>
          </div>
        </dl>
      </section>
    </aside>
  </div>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
