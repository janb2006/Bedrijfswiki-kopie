<?php
/**
 * Navigatie in een zijbalk links. Opent ook het hoofdvak; includes/footer.php sluit het weer.
 * Pass $activePage: 'data' | 'ai-chat' | 'review' | 'dashboard' | 'admin' | 'settings'
 * Controle en Beheer zijn alleen zichtbaar voor rollen met die rechten.
 */
require_once __DIR__ . '/workflow.php';

$activePage = $activePage ?? '';
$navUser = govCurrentUser();
$navPending = $navUser && ($navUser['can_review'] || $navUser['can_manage']) ? wfPendingCount($navUser) : 0;
$GLOBALS['appShell'] = true;

$navLink = function (string $key, string $href, string $label, int $badge = 0) use ($activePage): string {
    return '<a href="' . $href . '" class="nav-link' . ($activePage === $key ? ' active' : '') . '"'
        . ($activePage === $key ? ' aria-current="page"' : '') . '>'
        . '<span>' . e($label) . '</span>'
        . ($badge ? '<span class="nav-badge">' . $badge . '</span>' : '')
        . '</a>';
};
?>
<div class="app">
  <aside class="sidebar">
    <a href="dashboard.php" class="brand">
      <?php if ($navLogo = themeLogo()): ?>
        <img class="brand-logo brand-logo-<?= e(themeEffective()) ?>" src="<?= e($navLogo) ?>" alt="<?= e(themeAll()[themeEffective()]['name']) ?>">
      <?php endif; ?>
      <span class="brand-name">Database</span>
      <span class="brand-client"><?= e($navUser['username'] ?? '') ?></span>
    </a>

    <nav class="sidebar-nav" aria-label="Hoofdmenu">
      <p class="nav-group">Werkruimte</p>
      <?= $navLink('dashboard', 'dashboard.php', 'Dashboard') ?>
      <?= $navLink('data', 'data.php', 'Documenten') ?>
      <?= $navLink('ai-chat', 'ai-chat.php', 'AI Chat') ?>
      <?= $navLink('guide', 'handleiding.php', 'Handleiding') ?>

      <?php if ($navUser && ($navUser['can_review'] || $navUser['can_manage'])): ?>
        <p class="nav-group">Kwaliteit</p>
        <?= $navLink('review', 'review.php', 'Controle', $navPending) ?>
      <?php endif; ?>

      <?php if ($navUser && $navUser['can_manage']): ?>
        <p class="nav-group">Systeem</p>
        <?= $navLink('admin', 'admin.php', 'Beheer') ?>
      <?php endif; ?>
    </nav>

    <div class="sidebar-user">
      <div class="user-name"><?= e($navUser['display_name'] ?? '') ?></div>
      <div class="user-role"><?= e($navUser['role_name'] ?? '') ?></div>
      <div class="user-links">
        <a href="settings.php" class="<?= $activePage === 'settings' ? 'active' : '' ?>">Instellingen</a>
        <a href="logout.php">Uitloggen</a>
      </div>
    </div>
  </aside>

  <div class="main">
