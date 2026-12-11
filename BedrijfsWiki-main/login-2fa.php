<?php
/**
 * Tweede stap van het inloggen: een 6-cijferige code uit de authenticator-app (Microsoft Authenticator)
 * of uit een e-mail naar het adres van je account (includes/email-otp.php).
 * Je komt hier alleen na een goed wachtwoord (loginAs in includes/auth.php zet $_SESSION['2fa_pending']).
 */
require __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: data.php');
    exit;
}

$username = loginPending2fa();
if ($username === null) {
    header('Location: login.php');
    exit;
}

$hasApp = totpEnabled($username);
$hasEmail = emailOtpEnabled($username);
$email = userEmail($username);
$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'verify');
    if (!csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Je sessie is verlopen. Probeer het opnieuw.';
    } elseif ($action === 'skip' && DEV_SKIP_2FA) {
        // Alleen in development (DEV_SKIP_2FA in includes/config.php): wachtwoord klopte, code overslaan
        govAudit('login_2fa_skipped', null, 'Sla 2FA over (development)', $username);
        loginFinish($username);
        header('Location: data.php');
        exit;
    } elseif ($action === 'send_email' && $hasEmail) {
        try {
            emailOtpSend('login', $username, $email);
            govAudit('login_2fa_email_sent', null, emailMask($email), $username);
            $notice = 'Er is een code gestuurd naar ' . emailMask($email) . '. Kijk ook in je spam.';
        } catch (RuntimeException $e) {
            $error = dbUserMessage($e);
        }
    } else {
        $code = (string)($_POST['code'] ?? '');
        $ok = ($hasApp && totpVerifyUser($username, $code))
            || ($hasEmail && emailOtpVerify('login', $username, $code, $email));
        if ($ok) {
            loginFinish($username);
            header('Location: data.php');
            exit;
        }
        $_SESSION['2fa_pending']['tries']++;
        govAudit('login_2fa_failed', null, 'Poging ' . $_SESSION['2fa_pending']['tries'], $username);
        if (loginPending2fa() === null) {
            header('Location: login.php?2fa=blocked');
            exit;
        }
        $left = TOTP_MAX_TRIES - $_SESSION['2fa_pending']['tries'];
        $error = 'Deze code klopt niet, is verlopen of is al gebruikt. Nog ' . $left . ' ' . ($left === 1 ? 'poging' : 'pogingen') . '.';
    }
} elseif ($hasEmail && !$hasApp && empty($_SESSION['2fa_pending']['auto_sent'])) {
    // Alleen e-mail: meteen een code sturen (één keer; opnieuw sturen gaat met de knop)
    $_SESSION['2fa_pending']['auto_sent'] = true;
    try {
        emailOtpSend('login', $username, $email);
        govAudit('login_2fa_email_sent', null, emailMask($email), $username);
    } catch (RuntimeException $e) {
        $error = dbUserMessage($e);
    }
}

$sentTo = $hasEmail ? emailOtpSentTo('login', $username) : null;
if ($notice === '' && $error === '' && $sentTo !== null) {
    $notice = 'Er is een code gestuurd naar ' . $sentTo . '. Kijk ook in je spam.';
}

$pageTitle = 'Verificatiecode';
$neutralTheme = true;
require __DIR__ . '/includes/head.php';
?>

<main class="login-page">
  <div class="login-card">
    <p class="login-brand">Data Beheer Systeem <span>Bedrijfswiki</span></p>
    <h1>Verificatiecode</h1>
    <p class="login-sub">
      <?php if ($hasApp && $hasEmail): ?>
        Vul de 6-cijferige code in uit <strong>Microsoft Authenticator</strong>, of laat een code naar je e-mail sturen.
      <?php elseif ($hasApp): ?>
        Open <strong>Microsoft Authenticator</strong> op je telefoon en vul de 6-cijferige code in die bij de bedrijfswiki staat.
      <?php else: ?>
        Vul de 6-cijferige code in die we naar je e-mail hebben gestuurd.
      <?php endif; ?>
    </p>

    <?php if ($error): ?>
      <p class="login-error"><?= e($error) ?></p>
    <?php elseif ($notice): ?>
      <p class="login-notice"><?= e($notice) ?></p>
    <?php endif; ?>

    <form method="post" action="login-2fa.php" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="verify">
      <div class="form-group">
        <label class="form-label" for="code">Code</label>
        <input class="form-input totp-input" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7"
          autocomplete="one-time-code" placeholder="123 456" required autofocus>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Bevestigen</button>
    </form>

    <?php if ($hasEmail): ?>
      <form method="post" action="login-2fa.php" class="totp-skip">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="send_email">
        <button type="submit" class="btn btn-secondary btn-block">
          <?= $sentTo !== null ? 'Stuur een nieuwe code' : 'Stuur code naar ' . e(emailMask($email)) ?>
        </button>
      </form>
    <?php endif; ?>

    <?php if (DEV_SKIP_2FA): ?>
      <form method="post" action="login-2fa.php" class="totp-skip">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="skip">
        <button type="submit" class="btn btn-secondary btn-block">Sla 2FA over (development)</button>
      </form>
    <?php endif; ?>

    <p class="login-hint">
      Geen toegang meer tot je telefoon of e-mail? Vraag een beheerder om je tweestapsverificatie te resetten.
      <br><a href="logout.php">Annuleren en terug naar inloggen</a>
    </p>
  </div>
</main>

<script src="assets/js/two-factor.js?v=<?= filemtime(__DIR__ . '/assets/js/two-factor.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
