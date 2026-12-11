<?php
require __DIR__ . '/includes/auth.php';

$error = ($_GET['2fa'] ?? '') === 'blocked'
    ? 'Te vaak een verkeerde verificatiecode. Log opnieuw in met je wachtwoord.' : '';

if (isLoggedIn()) {
    header('Location: data.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (attemptLogin($username, $password)) {
        // Met tweestapsverificatie eerst nog de code uit de app
        header('Location: ' . (isset($_SESSION['user']) ? 'data.php' : 'login-2fa.php'));
        exit;
    }

    $error = $GLOBALS['loginError'] ?: 'Onjuiste gebruikersnaam of wachtwoord.';
}

// Nog niet geregistreerd: testomgeving, met de testlogin
$registered = companyRegistered();
// Testlogin admin / admin: alleen lokaal (TEST_LOGIN) en zolang er geen bedrijf is geregistreerd
$testLogin = TEST_LOGIN && !$registered;

// Geen logo, bedrijfsnaam of huisstijl: ook iemand van een ander bedrijf kan hier inloggen
$pageTitle = 'Inloggen';
$neutralTheme = true;
require __DIR__ . '/includes/head.php';
?>

<main class="login-page">
  <div class="login-card">
    <p class="login-brand">Data Beheer Systeem <span>Bedrijfswiki</span></p>
    <h1>Inloggen</h1>
    <p class="login-sub">Log in met je account van de bedrijfswiki.</p>

    <?php if ($error): ?>
      <p class="login-error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="on">
      <div class="form-group">
        <label class="form-label" for="username">Gebruikersnaam of e-mailadres</label>
        <input class="form-input" type="text" id="username" name="username" autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? ($testLogin ? 'admin' : '')) ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Wachtwoord</label>
        <input class="form-input" type="password" id="password" name="password" autocomplete="current-password" value="<?= $testLogin ? 'admin' : '' ?>">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Inloggen</button>
    </form>

    <?php if (!REGISTRATION_ENABLED): ?>
      <p class="login-hint">
        Geen account? Vraag je beheerder om een account.
      </p>
    <?php elseif (!$registered): ?>
      <?php if ($testLogin): ?>
      <p class="login-hint">
        Testlogin: <strong>admin</strong> / <strong>admin</strong>
      </p>
      <?php endif; ?>
      <!-- Alleen zolang er nog geen bedrijf is: de eigenaar registreert, collega's krijgen een uitnodiging -->
      <div class="register-cta">
        <p class="register-cta-text">
          <strong>Eigenaar van het bedrijf?</strong>
          <span>Registreer je bedrijf en maak het beheerdersaccount aan. Collega's nodig je daarna uit.</span>
        </p>
        <a href="register.php" class="btn btn-secondary btn-block">Bedrijf registreren</a>
      </div>
    <?php else: ?>
      <p class="login-hint">
        Geen account? Vraag je beheerder om een uitnodigingslink.
      </p>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
