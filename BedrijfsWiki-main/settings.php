<?php
require __DIR__ . '/includes/auth.php';
requireLogin();
$user = govCurrentUser();

$pageTitle = 'Instellingen';
$activePage = 'settings';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <header class="page-header">
    <div>
      <p class="crumbs">Account</p>
      <h1 class="page-title">Instellingen</h1>
      <p class="page-sub">Je profiel, voorkeuren en wachtwoord.</p>
    </div>
    <div class="page-actions">
      <button type="button" class="btn btn-secondary" data-cancel="data.php">Annuleren</button>
      <button type="submit" class="btn btn-primary" form="settings-form">Opslaan</button>
    </div>
  </header>

  <form id="settings-form" class="settings-grid" autocomplete="off">
    <section class="card">
      <h2 class="card-title">Profiel</h2>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label" for="name">Naam</label>
          <input class="form-input" type="text" id="name" name="name" value="">
        </div>
        <div class="form-group">
          <label class="form-label" for="email">E-mailadres</label>
          <input class="form-input" type="email" id="email" name="email" value="">
        </div>
        <div class="form-group">
          <label class="form-label" for="role">Functie</label>
          <input class="form-input" type="text" id="role" name="role" value="">
        </div>
        <div class="form-group">
          <label class="form-label" for="company">Bedrijf</label>
          <input class="form-input" type="text" id="company" name="company" value="">
        </div>
      </div>
    </section>

    <section class="card">
      <h2 class="card-title">Rol en toegang</h2>
      <dl class="meta-list">
        <div class="meta-field">
          <dt class="meta-label">Rol</dt>
          <dd class="meta-value"><?= e($user['role_name']) ?></dd>
        </div>
        <div class="meta-field">
          <dt class="meta-label">Afdelingen</dt>
          <dd class="meta-value"><?= e(implode(', ', $user['department_names']) ?: 'geen') ?></dd>
        </div>
      </dl>
      <p class="form-hint">Je rol en afdelingen bepalen welke documenten je ziet en wat de AI je mag antwoorden. Een beheerder kan ze wijzigen.</p>
    </section>

    <section class="card">
      <h2 class="card-title">Voorkeuren</h2>
      <label class="form-check">
        <input type="checkbox" name="email_notifications" value="1">
        E-mailnotificaties ontvangen
      </label>
      <label class="form-check">
        <input type="checkbox" name="dark_mode" value="1">
        Donkere modus inschakelen
      </label>
      <div class="form-group">
        <label class="form-label" for="language">Taal</label>
        <select class="form-select" id="language" name="language">
          <option value="nl" selected>Nederlands</option>
          <option value="en">English</option>
        </select>
      </div>
    </section>

    <section class="card">
      <h2 class="card-title">Wachtwoord wijzigen</h2>
      <div class="form-group">
        <label class="form-label" for="current-password">Huidig wachtwoord</label>
        <input class="form-input" type="password" id="current-password" name="current_password" value="" autocomplete="current-password">
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label" for="new-password">Nieuw wachtwoord</label>
          <input class="form-input" type="password" id="new-password" name="new_password" value="" autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="confirm-password">Herhaal nieuw wachtwoord</label>
          <input class="form-input" type="password" id="confirm-password" name="confirm_password" value="" autocomplete="new-password">
        </div>
      </div>
      <p class="form-hint">Laat leeg als je je wachtwoord niet wilt wijzigen. Een nieuw wachtwoord heeft minimaal <?= PASSWORD_MIN_LENGTH ?> tekens en is niet je gebruikersnaam.</p>
    </section>
  </form>

  <?php $has2fa = totpEnabled($user['username']) || emailOtpEnabled($user['username']); ?>
  <section class="card section-gap narrow-card" id="tweestapsverificatie">
    <h2 class="card-title">Tweestapsverificatie
      <span class="tag <?= $has2fa ? 'tag-approved' : 'tag-pending' ?>"><?= $has2fa ? 'Aan' : 'Uit' ?></span></h2>
    <p class="form-hint section-intro">Beveilig je account met een code uit <strong>Microsoft Authenticator</strong> op je telefoon, of met een code per e-mail.
      Daarna vraagt de wiki bij het inloggen, na je wachtwoord, om die code.</p>
    <a class="btn <?= $has2fa ? 'btn-secondary' : 'btn-primary' ?>" href="tweestapsverificatie.php"><?= $has2fa ? 'Beheren' : 'Instellen' ?></a>
  </section>

  <?php $savedTheme = themeEffective(); ?>
  <section class="card section-gap" id="vormgeving">
    <h2 class="card-title">Vormgeving</h2>
    <p class="form-hint section-intro">Kies hoe de website eruitziet. Dit geldt alleen <strong>op dit apparaat</strong>, ook als anderen met hetzelfde account inloggen.
      Klik op een stijl om hem te bekijken; bewaard wordt hij pas met de knop.</p>
    <div id="theme-form" data-saved="<?= e($savedTheme) ?>" data-cookie="<?= e(THEME_COOKIE) ?>">
      <div class="theme-grid">
        <?php foreach (themeOptions() as $key => $t): $c = $t['preview']; ?>
          <label class="theme-option">
            <input type="radio" name="theme" value="<?= e($key) ?>" <?= $key === $savedTheme ? 'checked' : '' ?>
              data-font="<?= e(themeFontUrl($key)) ?>" data-logo="<?= e($t['logo'] ?? '') ?>" data-name="<?= e($t['name']) ?>">
            <span class="theme-preview" aria-hidden="true"
              style="--p-bg: <?= e($c['bg']) ?>; --p-side: <?= e($c['side']) ?>; --p-surface: <?= e($c['surface']) ?>; --p-line: <?= e($c['line']) ?>; --p-text: <?= e($c['text']) ?>; --p-primary: <?= e($c['primary']) ?>; --p-heading: <?= e($c['heading']) ?>; --p-bar: <?= e($c['bar'] ?? 'transparent') ?>;">
              <span class="tp-side"><span></span><span></span><span></span></span>
              <span class="tp-main">
                <span class="tp-title"></span>
                <span class="tp-card"><span></span><span></span><span class="tp-btn"></span></span>
              </span>
            </span>
            <span class="theme-info">
              <strong><?= e($t['name']) ?></strong>
              <?php if (isset($t['company'])): ?><span class="tag">Bedrijfsstijl</span><?php endif; ?>
              <span class="tag tag-approved theme-in-use"<?= $key === $savedTheme ? '' : ' hidden' ?>>In gebruik</span>
              <span class="theme-desc"><?= e($t['description']) ?></span>
            </span>
          </label>
        <?php endforeach; ?>
      </div>
      <div class="theme-actions">
        <p class="theme-unsaved" id="theme-unsaved" hidden>Voorbeeld van <strong id="theme-unsaved-name"></strong>. Nog niet opgeslagen.</p>
        <button type="button" class="btn btn-secondary" id="theme-reset" hidden>Terug naar huidige</button>
        <button type="button" class="btn btn-primary" id="theme-save">Stijl opslaan op dit apparaat</button>
      </div>
    </div>
  </section>
</main>

<script src="assets/js/theme-picker.js?v=<?= filemtime(__DIR__ . '/assets/js/theme-picker.js') ?>"></script>
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
