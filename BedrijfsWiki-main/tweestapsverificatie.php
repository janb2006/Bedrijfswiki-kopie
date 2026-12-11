<?php
/**
 * Tweestapsverificatie instellen (Instellingen → Tweestapsverificatie).
 * Aanzetten: scan de QR-code met Microsoft Authenticator en bevestig met een code uit de app.
 * Pas na die bevestiging wordt het geheim opgeslagen; tot dan staat het alleen in de sessie.
 * Uitzetten kan alleen met een geldige code. Telefoon kwijt: een beheerder kan het resetten (Beheer → Gebruikers).
 * Code per e-mail: aan- of uitzetten na een code die naar je e-mailadres is gestuurd (includes/email-otp.php).
 */
require __DIR__ . '/includes/auth.php';
requireLogin();
$user = govCurrentUser();
$username = $user['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $code = (string)($_POST['code'] ?? '');
    $flash = ['error', 'Je sessie is verlopen. Probeer het opnieuw.'];

    if (csrfValid($_POST['csrf'] ?? null)) {
        if ($action === 'enable' && !totpEnabled($username)) {
            $secret = (string)($_SESSION['totp_setup'] ?? '');
            $counter = $secret !== '' ? totpMatch($secret, $code) : null;
            if ($counter === null) {
                $flash = ['error', 'De code klopt niet. Controleer of de tijd op je telefoon goed staat en probeer de nieuwste code.'];
            } else {
                totpEnable($username, $secret, $counter);
                unset($_SESSION['totp_setup']);
                session_regenerate_id(true);
                govAudit('2fa_enabled', null, 'Authenticator-app gekoppeld');
                $flash = ['success', 'De app is gekoppeld. Vanaf nu vraagt de wiki bij het inloggen om een code uit de app.'];
            }
        } elseif ($action === 'disable' && totpEnabled($username)) {
            if (totpVerifyUser($username, $code)) {
                totpDisable($username);
                govAudit('2fa_disabled', null, 'Door de gebruiker zelf');
                $flash = ['success', 'De app is ontkoppeld.'];
            } else {
                $flash = ['error', 'De code klopt niet of is al gebruikt. De app is nog gekoppeld.'];
            }
        } elseif ($action === 'email_send') {
            try {
                emailOtpSend('setup', $username, $user['email']);
                $flash = ['success', 'Er is een code gestuurd naar ' . emailMask($user['email']) . '. Kijk ook in je spam.'];
            } catch (RuntimeException $e) {
                $flash = ['error', dbUserMessage($e)];
            }
        } elseif ($action === 'email_confirm') {
            $wasOn = emailOtpEnabled($username);
            if (emailOtpVerify('setup', $username, $code, $user['email'])) {
                emailOtpSet($username, !$wasOn);
                govAudit($wasOn ? '2fa_email_disabled' : '2fa_email_enabled', null, emailMask($user['email']));
                $flash = ['success', $wasOn
                    ? 'Code per e-mail staat uit.'
                    : 'Code per e-mail staat aan. Bij het inloggen krijg je een code op ' . emailMask($user['email']) . '.'];
            } else {
                $flash = ['error', 'De code klopt niet, is verlopen of is al gebruikt. Vraag zo nodig een nieuwe code.'];
            }
        } elseif ($action === 'new_secret') {
            unset($_SESSION['totp_setup']);
            $flash = ['success', 'Er is een nieuwe QR-code gemaakt. Verwijder een eventuele oude koppeling uit de app.'];
        } else {
            $flash = ['error', 'Deze actie kan nu niet.'];
        }
    }
    $_SESSION['flash'] = $flash;
    header('Location: tweestapsverificatie.php');
    exit;
}

$enabled = totpEnabled($username);
if (!$enabled && empty($_SESSION['totp_setup'])) {
    $_SESSION['totp_setup'] = totpNewSecret();
}
$secret = $enabled ? '' : (string)$_SESSION['totp_setup'];
$account = $user['email'] !== '' ? $user['email'] : $username;
$emailOn = emailOtpEnabled($username);
$emailSentTo = emailOtpSentTo('setup', $username);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$csrf = csrfToken();

$pageTitle = 'Tweestapsverificatie';
$activePage = 'settings';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <header class="page-header">
    <div>
      <p class="crumbs"><a href="settings.php">Instellingen</a></p>
      <h1 class="page-title">Tweestapsverificatie</h1>
      <p class="page-sub">Extra beveiliging: naast je wachtwoord vul je bij het inloggen een code in uit een app op je telefoon of uit je e-mail.</p>
    </div>
  </header>

  <?php if ($flash): ?>
    <p class="upload-status is-<?= e($flash[0]) ?> page-flash"><?= e($flash[1]) ?></p>
  <?php endif; ?>

  <?php if ($enabled): ?>
    <section class="card narrow-card">
      <h2 class="card-title">Status <span class="tag tag-approved">Aan</span></h2>
      <p>Je account is gekoppeld aan een authenticator-app. Bij het inloggen vraagt de wiki na je wachtwoord om de 6-cijferige code uit de app.</p>
      <p class="form-hint">Nieuwe telefoon? Zet tweestapsverificatie hier uit (met een code van je oude telefoon) en daarna weer aan.
        Ben je je telefoon kwijt, vraag dan een beheerder om het te resetten.</p>

      <form method="post" action="tweestapsverificatie.php" class="totp-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="disable">
        <div class="form-group">
          <label class="form-label" for="code">Code uit de app</label>
          <input class="form-input totp-input" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7"
            autocomplete="one-time-code" placeholder="123 456" required>
        </div>
        <button type="submit" class="btn btn-secondary">Tweestapsverificatie uitzetten</button>
      </form>
    </section>
  <?php else: ?>
    <section class="card narrow-card">
      <h2 class="card-title">Instellen met Microsoft Authenticator <span class="tag tag-pending">Uit</span></h2>
      <ol class="totp-steps">
        <li>Installeer <strong>Microsoft Authenticator</strong> op je telefoon (App Store of Google Play).</li>
        <li>Tik in de app op <strong>+</strong> &rarr; <strong>Ander account (Google, Facebook, enz.)</strong> en scan de QR-code hieronder.</li>
        <li>Vul de 6-cijferige code in die de app nu toont, en klik op <strong>Aanzetten</strong>.</li>
      </ol>

      <div class="totp-setup">
        <div class="totp-qr" data-totp-uri="<?= e(totpUri($secret, $account)) ?>" role="img" aria-label="QR-code om te scannen met de authenticator-app">
          <noscript>Zet JavaScript aan om de QR-code te zien, of vul de sleutel hiernaast handmatig in.</noscript>
        </div>
        <div class="totp-manual">
          <p class="form-label">Kun je niet scannen?</p>
          <p class="form-hint">Kies in de app <em>Code handmatig invoeren</em> en vul in:</p>
          <dl class="meta-list">
            <div class="meta-field"><dt class="meta-label">Accountnaam</dt><dd class="meta-value"><?= e(totpIssuer()) ?> (<?= e($account) ?>)</dd></div>
            <div class="meta-field"><dt class="meta-label">Geheime sleutel</dt><dd class="meta-value"><code class="totp-secret"><?= e(totpFormatSecret($secret)) ?></code></dd></div>
          </dl>
        </div>
      </div>

      <form method="post" action="tweestapsverificatie.php" class="totp-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="enable">
        <div class="form-group">
          <label class="form-label" for="code">Code uit de app</label>
          <input class="form-input totp-input" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7"
            autocomplete="one-time-code" placeholder="123 456" required>
        </div>
        <button type="submit" class="btn btn-primary">Aanzetten</button>
      </form>

      <form method="post" action="tweestapsverificatie.php" class="totp-new">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="new_secret">
        <button type="submit" class="btn btn-secondary btn-sm">Nieuwe QR-code maken</button>
      </form>
    </section>
  <?php endif; ?>
  <section class="card narrow-card section-gap">
    <h2 class="card-title">Code per e-mail
      <span class="tag <?= $emailOn ? 'tag-approved' : 'tag-pending' ?>"><?= $emailOn ? 'Aan' : 'Uit' ?></span></h2>
    <?php if ($user['email'] === ''): ?>
      <p>Er staat nog geen e-mailadres bij je account. Vul het in bij <a href="settings.php">Instellingen → Profiel</a> en kom dan terug.</p>
    <?php else: ?>
      <p><?= $emailOn
          ? 'Bij het inloggen kun je een 6-cijferige code laten sturen naar <strong>' . e(emailMask($user['email'])) . '</strong>.'
          : 'Krijg bij het inloggen een 6-cijferige code op <strong>' . e(emailMask($user['email'])) . '</strong>. Handig als je de app niet bij de hand hebt.' ?></p>
      <p class="form-hint">Eerst sturen we een code naar dit adres, zodat zeker is dat de e-mail aankomt. Ander e-mailadres ingevuld? Dan gaat dit vanzelf uit.</p>

      <?php if ($emailSentTo === null): ?>
        <form method="post" action="tweestapsverificatie.php">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="email_send">
          <button type="submit" class="btn <?= $emailOn ? 'btn-secondary' : 'btn-primary' ?>">Stuur code om <?= $emailOn ? 'uit' : 'aan' ?> te zetten</button>
        </form>
      <?php else: ?>
        <form method="post" action="tweestapsverificatie.php" class="totp-form">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="email_confirm">
          <div class="form-group">
            <label class="form-label" for="email-code">Code uit de e-mail</label>
            <input class="form-input totp-input" type="text" id="email-code" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7"
              autocomplete="one-time-code" placeholder="123 456" required>
          </div>
          <button type="submit" class="btn btn-primary"><?= $emailOn ? 'Uitzetten' : 'Aanzetten' ?></button>
        </form>
        <form method="post" action="tweestapsverificatie.php" class="totp-new">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="email_send">
          <button type="submit" class="btn btn-secondary btn-sm">Stuur een nieuwe code</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</main>

<script src="assets/js/vendor/qrcode.min.js?v=1.4.4"></script>
<script src="assets/js/two-factor.js?v=<?= filemtime(__DIR__ . '/assets/js/two-factor.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
