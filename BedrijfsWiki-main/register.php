<?php
/**
 * Bedrijf registreren: wizard voor de installatie.
 * Stappen: welkom → bedrijf en website → beheerdersaccount → stijl → controleren.
 * Wie mag: de eigenaar zolang er nog geen bedrijf is, daarna alleen een ingelogde beheerder
 * (Beheer → Bedrijf opnieuw registreren). Collega's komen erbij via een uitnodiging (join.php).
 * Na afronden is de nieuwe beheerder ingelogd. Opnieuw registreren vervangt bedrijfsgegevens en stijl.
 * De logica staat in includes/company.php, de stappen en animaties in assets/js/register.js.
 */
require __DIR__ . '/includes/auth.php';

$me = isLoggedIn() ? govCurrentUser() : null;
// Uit via REGISTRATION_ENABLED in includes/config.php
$mayRegister = REGISTRATION_ENABLED && (!companyRegistered() || ($me !== null && $me['can_manage']));

/* ---------- Afronden (fetch vanuit register.js) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $reply = function (int $status, array $data): never {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    };
    if (!$mayRegister) {
        $reply(403, ['ok' => false, 'step' => 1, 'message' => 'Het bedrijf is al geregistreerd. Alleen een beheerder kan opnieuw registreren.']);
    }
    if (!csrfValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        $reply(403, ['ok' => false, 'step' => 1, 'message' => 'Je sessie is verlopen. Ververs de pagina en probeer het opnieuw.']);
    }
    $in = json_decode((string)file_get_contents('php://input'), true);
    try {
        $username = companyRegister(is_array($in) ? $in : []);
    } catch (CompanyException $e) {
        $reply(422, ['ok' => false, 'step' => $e->step(), 'message' => $e->getMessage()]);
    }
    loginAs($username);
    $reply(200, ['ok' => true, 'redirect' => 'dashboard.php']);
}

if (!$mayRegister) {
    header('Location: login.php');
    exit;
}

$currentCompany = companySetting('company_name');

/* Gegevens voor de wizard: thema's met voorbeeldkleuren en de bedrijven die we herkennen */
$themes = [];
foreach (themeAll() as $key => $t) {
    $themes[$key] = ['name' => $t['name'], 'description' => $t['description'], 'company' => $t['company'] ?? null,
        'logo' => $t['logo'] ?? null, 'font' => themeFontUrl($key), 'preview' => $t['preview']];
}
$known = array_map(fn ($c) => ['name' => $c['name'], 'hosts' => $c['hosts']], COMPANY_KNOWN);

$pageTitle = 'Bedrijf registreren';
$neutralTheme = true;
require __DIR__ . '/includes/head.php';
?>

<main class="register-page">
  <div class="register-shell">
    <header class="register-head">
      <p class="register-brand">Data Beheer Systeem</p>
      <ol class="register-steps" aria-label="Stappen">
        <li data-step-label="1" class="is-current">Welkom</li>
        <li data-step-label="2">Bedrijf</li>
        <li data-step-label="3">Beheerder</li>
        <li data-step-label="4">Stijl</li>
        <li data-step-label="5">Controleren</li>
      </ol>
      <div class="register-progress" aria-hidden="true"><span id="register-progress-bar"></span></div>
    </header>

    <form id="register-form" class="register-card" novalidate autocomplete="off">
      <!-- 1. Welkom -->
      <section class="wizard-step is-active" data-step="1">
        <h1 class="wizard-title"><?= $currentCompany !== '' ? 'Bedrijf opnieuw registreren' : 'Registreer je bedrijf' ?></h1>
        <p class="wizard-lead">In een paar stappen staat jullie eigen bedrijfswiki klaar.</p>
        <?php if ($currentCompany !== ''): ?>
          <p class="upload-status is-info register-notice">
            Er is al een bedrijf geregistreerd.
            Opnieuw registreren vervangt de bedrijfsgegevens en de stijl, en maakt een nieuw beheerdersaccount aan.
            Bestaande gebruikers en documenten blijven staan.
          </p>
        <?php endif; ?>
        <ul class="wizard-points">
          <li><strong>Je bedrijf</strong><span>Naam en website. Herkennen we de website, dan staat de huisstijl meteen klaar.</span></li>
          <li><strong>Je beheerdersaccount</strong><span>Daarmee beheer je gebruikers, rollen en de vormgeving.</span></li>
          <li><strong>Je stijl</strong><span>Kies hoe de website eruitziet. Je ziet het meteen.</span></li>
        </ul>
        <div class="wizard-actions">
          <a href="login.php" class="btn btn-secondary">Terug naar inloggen</a>
          <button type="button" class="btn btn-primary" data-next>Beginnen</button>
        </div>
      </section>

      <!-- 2. Bedrijf -->
      <section class="wizard-step" data-step="2" hidden>
        <h2 class="wizard-title">Over je bedrijf</h2>
        <p class="wizard-lead">Deze gegevens zie je later terug in de wiki.</p>
        <div class="form-group">
          <label class="form-label" for="company_name">Bedrijfsnaam</label>
          <input class="form-input" id="company_name" name="company_name" maxlength="100" required placeholder="Bijvoorbeeld Addit BV">
        </div>
        <div class="form-group">
          <label class="form-label" for="website">Website</label>
          <input class="form-input" id="website" name="website" maxlength="255" required placeholder="www.jouwbedrijf.nl" inputmode="url">
          <p class="form-hint">Bij de website van Addit of Nedinsco zetten we de eigen huisstijl alvast klaar.</p>
        </div>
        <div class="company-match" id="company-match" hidden>
          <img id="company-match-logo" alt="">
          <div>
            <strong id="company-match-title"></strong>
            <span>De huisstijl staat klaar bij stap 4.</span>
          </div>
        </div>
        <div class="wizard-actions">
          <button type="button" class="btn btn-secondary" data-prev>Terug</button>
          <button type="button" class="btn btn-primary" data-next>Volgende</button>
        </div>
      </section>

      <!-- 3. Beheerder -->
      <section class="wizard-step" data-step="3" hidden>
        <h2 class="wizard-title">Je beheerdersaccount</h2>
        <p class="wizard-lead">Met dit account log je in en richt je de wiki in. Collega's voeg je later toe onder Beheer.</p>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label" for="admin_name">Je naam</label>
            <input class="form-input" id="admin_name" name="admin_name" maxlength="150" required placeholder="Voor- en achternaam" autocomplete="name">
          </div>
          <div class="form-group">
            <label class="form-label" for="username">Gebruikersnaam</label>
            <input class="form-input" id="username" name="username" maxlength="100" required placeholder="bijvoorbeeld j.jansen" autocomplete="username">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="email">E-mailadres</label>
          <input class="form-input" id="email" name="email" type="email" maxlength="190" required placeholder="naam@jouwbedrijf.nl" autocomplete="email">
          <p class="form-hint">Je kunt ook inloggen met dit e-mailadres.</p>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label" for="password">Wachtwoord</label>
            <input class="form-input" id="password" name="password" type="password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required autocomplete="new-password">
            <div class="password-meter" aria-hidden="true"><span id="password-meter-bar"></span></div>
            <p class="form-hint" id="password-hint">Minimaal <?= PASSWORD_MIN_LENGTH ?> tekens.</p>
          </div>
          <div class="form-group">
            <label class="form-label" for="password_repeat">Herhaal wachtwoord</label>
            <input class="form-input" id="password_repeat" name="password_repeat" type="password" minlength="<?= PASSWORD_MIN_LENGTH ?>" required autocomplete="new-password">
          </div>
        </div>
        <div class="wizard-actions">
          <button type="button" class="btn btn-secondary" data-prev>Terug</button>
          <button type="button" class="btn btn-primary" data-next>Volgende</button>
        </div>
      </section>

      <!-- 4. Stijl -->
      <section class="wizard-step" data-step="4" hidden>
        <h2 class="wizard-title">Kies je stijl</h2>
        <p class="wizard-lead">Klik op een stijl: de pagina verandert meteen mee. Later wijzig je dit onder Beheer → Vormgeving.</p>
        <div class="theme-grid" id="theme-choices"></div>
        <div class="wizard-actions">
          <button type="button" class="btn btn-secondary" data-prev>Terug</button>
          <button type="button" class="btn btn-primary" data-next>Volgende</button>
        </div>
      </section>

      <!-- 5. Controleren -->
      <section class="wizard-step" data-step="5" hidden>
        <h2 class="wizard-title">Klopt alles?</h2>
        <p class="wizard-lead">Controleer je gegevens. Met Terug pas je nog iets aan.</p>
        <dl class="meta-list wizard-summary" id="register-summary"></dl>
        <p class="upload-status is-error" id="register-error" role="alert" hidden></p>
        <div class="wizard-actions">
          <button type="button" class="btn btn-secondary" data-prev>Terug</button>
          <button type="submit" class="btn btn-primary" id="register-submit">Registratie afronden</button>
        </div>
      </section>

      <!-- Klaar -->
      <section class="wizard-step wizard-done" data-step="6" hidden>
        <div class="done-check" aria-hidden="true"><span></span></div>
        <h2 class="wizard-title">Welkom bij je bedrijfswiki!</h2>
        <p class="wizard-lead" id="done-text">Je bent ingelogd. Je wordt doorgestuurd naar het dashboard.</p>
        <div class="wizard-actions wizard-actions-center">
          <a href="dashboard.php" class="btn btn-primary" id="done-link">Naar het dashboard</a>
        </div>
      </section>
    </form>
  </div>
</main>

<script id="register-data" type="application/json"><?= json_encode(['themes' => $themes, 'known' => $known, 'saved' => $theme], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="assets/js/register.js?v=<?= filemtime(__DIR__ . '/assets/js/register.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
