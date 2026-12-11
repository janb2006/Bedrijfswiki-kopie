<?php
require __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'AI Chat';
$activePage = 'ai-chat';
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/nav.php';
?>

<main class="page">
  <header class="page-header">
    <div>
      <p class="crumbs">Werkruimte</p>
      <h1 class="page-title">AI Chat</h1>
      <p class="page-sub">Stel een vraag over de wiki. Elk antwoord linkt naar het document waar het uit komt.</p>
    </div>
  </header>

  <div class="layout-side">
    <section class="card chat-card">
      <div class="chat-messages" id="chat-messages" aria-live="polite">
        <div class="chat-empty" id="chat-empty">
          <strong>Nog geen gesprek</strong>
          <p>Typ hieronder je vraag. Je krijgt alleen antwoord uit goedgekeurde documenten waar je toegang toe hebt.</p>
        </div>
      </div>

      <p class="chat-status warning" id="chat-status"></p>

      <form class="chat-input-bar" id="chat-form" autocomplete="off">
        <input
          class="form-input"
          type="text"
          id="chat-input"
          name="message"
          placeholder="Stel een vraag aan de AI..."
          value=""
          aria-label="Bericht aan de AI"
        >
        <button type="submit" class="btn btn-primary chat-send">Versturen</button>
      </form>
    </section>

    <aside class="stack">
      <section class="card">
        <h2 class="card-title">Zo werkt het</h2>
        <ul class="plain-list">
          <li>De AI zoekt alleen in documenten die door een controleur zijn goedgekeurd.</li>
          <li>Vertrouwelijke documenten waar je geen toegang toe hebt, worden overgeslagen.</li>
          <li>Onder elk antwoord staan de bronnen. Klik erop om het document te openen.</li>
          <li>Vraag je naar een knop of scherm, dan toont de AI de afbeelding uit het document.</li>
        </ul>
      </section>
      <section class="card">
        <h2 class="card-title">Voorbeeldvragen</h2>
        <ul class="plain-list muted">
          <li>Hoe verwerk ik een retour?</li>
          <li>Welke stappen horen bij een nieuwe klant?</li>
          <li>Waar vind ik de factuurinstellingen?</li>
        </ul>
      </section>
    </aside>
  </div>
</main>

<script src="assets/js/ai-chat.js?v=<?= filemtime(__DIR__ . '/assets/js/ai-chat.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
