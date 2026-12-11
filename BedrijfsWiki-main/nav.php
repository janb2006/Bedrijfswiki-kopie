<?php
/**
 * Shared top navigation.
 * Pass $activePage: 'data' | 'ai-chat' | 'dashboard' | 'settings'
 */
$activePage = $activePage ?? '';
?>
<header class="app-header">
  <div class="app-header-inner">
    <a href="data.php" class="brand">Data Beheer Systeem</a>
    <nav>
      <ul class="nav-links">
        <li>
          <a href="data.php" class="<?= $activePage === 'data' ? 'active' : '' ?>">Data</a>
        </li>
        <li>
          <a href="ai-chat.php" class="<?= $activePage === 'ai-chat' ? 'active' : '' ?>">AI Chat</a>
        </li>
        <li>
          <a href="dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        </li>
        <li>
          <a href="settings.php" class="<?= $activePage === 'settings' ? 'active' : '' ?>">Instellingen</a>
        </li>
        <li>
          <a href="logout.php">Uitloggen</a>
        </li>
      </ul>
    </nav>
  </div>
</header>
