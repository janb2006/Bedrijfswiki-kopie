<?php
/**
 * Page head. Set $pageTitle before including.
 * De browser praat niet meer rechtstreeks met de backend; JavaScript gebruikt api/wiki.php met het CSRF-token.
 * Het thema (Instellingen → Vormgeving, per apparaat) komt als data-theme op <html>, met het lettertype dat erbij hoort.
 * Zet $neutralTheme = true voor pagina's vóór het inloggen (inloggen, registreren): die tonen geen
 * huisstijl van een bedrijf, want ook iemand van een ander bedrijf kan daar komen. Dan wordt het 'licht'.
 */
$pageTitle = $pageTitle ?? 'Data Beheer Systeem';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/governance.php';
require_once __DIR__ . '/theme.php';
$theme = themeEffective();
if (!empty($neutralTheme) && isset(themeAll()[$theme]['company'])) {
    $theme = 'licht';
}
?>
<!DOCTYPE html>
<html lang="nl" data-theme="<?= htmlspecialchars($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — Data Beheer Systeem</title>
  <meta name="wiki-user" content="<?= htmlspecialchars($_SESSION['user'] ?? '') ?>">
  <meta name="csrf-token" content="<?= htmlspecialchars(session_status() === PHP_SESSION_ACTIVE ? csrfToken() : '') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?= htmlspecialchars(themeFontUrl($theme)) ?>">
  <link rel="stylesheet" href="assets/css/styles.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/styles.css') ?>">
  <script src="assets/js/toast.js?v=<?= filemtime(dirname(__DIR__) . '/assets/js/toast.js') ?>" defer></script>
</head>
<body>
