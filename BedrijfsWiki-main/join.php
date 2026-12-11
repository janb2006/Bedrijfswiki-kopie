<?php
/**
 * Account aanmaken met een uitnodiging van de beheerder (join.php?code=...).
 * De link hoort bij dit bedrijf, dus hier tonen we wel de bedrijfsnaam, het logo en de huisstijl.
 * Na aanmaken ben je ingelogd. De logica staat in includes/invites.php.
 */
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/invites.php';

// Uitnodigingen uit (REGISTRATION_ENABLED in includes/config.php): geen enkele link werkt
if (!REGISTRATION_ENABLED) {
    header('Location: login.php');
    exit;
}

$code = (string)($_GET['code'] ?? $_POST['code'] ?? '');
$invite = inviteFind($code);
$error = '';
$done = false;
$form = ['name' => '', 'username' => '', 'email' => $invite['email'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $invite !== null && $invite['valid']) {
    $form = array_merge($form, array_intersect_key($_POST, $form));
    if ($invite['email'] !== '') {
        $form['email'] = $invite['email'];
    }
    if (!csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Je sessie is verlopen. Probeer het opnieuw.';
    } else {
        try {
            $username = inviteAccept($code, array_merge($_POST, ['email' => $form['email']]));
            $done = loginAs($username);
        } catch (RuntimeException $e) {
            $error = dbUserMessage($e);
            $invite = inviteFind($code); // kan intussen verlopen of gebruikt zijn
        }
    }
}

$depNames = array_column(govDepartments(), 'name', 'id');
$company = companyDisplayName();
$pageTitle = 'Account aanmaken';
require __DIR__ . '/includes/head.php';
?>

<main class="register-page">
  <div class="register-shell join-shell">
    <div class="register-card">
      <?php if ($logo = themeLogo()): ?>
        <img class="join-logo" src="<?= e($logo) ?>" alt="<?= e($company) ?>">
      <?php endif; ?>

      <?php if ($done): ?>
        <section class="wizard-done">
          <div class="done-check" aria-hidden="true"><span></span></div>
          <h1 class="wizard-title">Welkom, <?= e($form['name']) ?>!</h1>
          <p class="wizard-lead">Je account is klaar en je bent ingelogd. Je gaat zo naar het dashboard.</p>
          <div class="wizard-actions wizard-actions-center">
            <a href="dashboard.php" class="btn btn-primary">Naar het dashboard</a>
          </div>
        </section>
        <script>
          window.addEventListener('DOMContentLoaded', () => {
            if (window.toastAfterNavigation) window.toastAfterNavigation('Welkom! Lees de Handleiding om te beginnen.');
            setTimeout(() => { location.href = 'dashboard.php'; }, 2800);
          });
        </script>

      <?php elseif ($invite === null || !$invite['valid']): ?>
        <h1 class="wizard-title">Uitnodiging niet geldig</h1>
        <p class="wizard-lead"><?= e($invite['reason'] ?? 'Deze uitnodigingslink bestaat niet.') ?> Vraag je beheerder om een nieuwe link.</p>
        <div class="wizard-actions wizard-actions-center">
          <a href="login.php" class="btn btn-secondary">Naar inloggen</a>
        </div>

      <?php else: ?>
        <h1 class="wizard-title">Je bent uitgenodigd</h1>
        <p class="wizard-lead">Maak je account aan voor de bedrijfswiki van <strong><?= e($company) ?></strong>.</p>
        <div class="invite-role">
          <span>Je wordt</span>
          <span class="tag"><?= e($invite['role_name']) ?></span>
          <?php foreach ($invite['department_ids'] as $depId): ?>
            <?php if (isset($depNames[$depId])): ?><span class="tag"><?= e($depNames[$depId]) ?></span><?php endif; ?>
          <?php endforeach; ?>
        </div>

        <?php if ($error): ?>
          <p class="upload-status is-error join-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post" action="join.php" class="join-form" autocomplete="off">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="code" value="<?= e($code) ?>">
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="name">Je naam</label>
              <input class="form-input" id="name" name="name" maxlength="150" required autocomplete="name" value="<?= e($form['name']) ?>">
            </div>
            <div class="form-group">
              <label class="form-label" for="username">Gebruikersnaam</label>
              <input class="form-input" id="username" name="username" maxlength="100" required autocomplete="username" value="<?= e($form['username']) ?>" placeholder="bijvoorbeeld j.jansen">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="email">E-mailadres</label>
            <input class="form-input" id="email" name="email" type="email" maxlength="190" required autocomplete="email"
              value="<?= e($form['email']) ?>" <?= $invite['email'] !== '' ? 'readonly' : '' ?>>
            <p class="form-hint">Je kunt ook inloggen met dit e-mailadres.</p>
          </div>
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="password">Wachtwoord</label>
              <input class="form-input" id="password" name="password" type="password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required autocomplete="new-password">
              <p class="form-hint">Minimaal <?= PASSWORD_MIN_LENGTH ?> tekens, niet je gebruikersnaam en geen bekend wachtwoord.</p>
            </div>
            <div class="form-group">
              <label class="form-label" for="password_repeat">Herhaal wachtwoord</label>
              <input class="form-input" id="password_repeat" name="password_repeat" type="password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required autocomplete="new-password">
            </div>
          </div>
          <div class="wizard-actions">
            <a href="login.php" class="btn btn-secondary">Ik heb al een account</a>
            <button type="submit" class="btn btn-primary">Account aanmaken</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
