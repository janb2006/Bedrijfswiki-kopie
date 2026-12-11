/**
 * Meldingen bovenaan het scherm die na 5 seconden vanzelf verdwijnen.
 * Wordt op elke pagina geladen (includes/head.php), zodat een melding ook na een paginawissel
 * getoond kan worden: toastAfterNavigation() bewaart hem kort in sessionStorage.
 */
(function () {
  const TOAST_MS = 5000;
  const PENDING_KEY = 'wiki-toast';

  /* Het lijntje onderaan loopt leeg tot hij weg gaat; met de muis erop blijft hij staan. */
  function toast(message, kind = 'success') {
    let stack = document.getElementById('toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'toast-stack';
      stack.className = 'toast-stack';
      document.body.appendChild(stack);
    }
    const el = document.createElement('div');
    el.className = 'toast is-' + kind;
    el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    el.style.setProperty('--toast-ms', TOAST_MS + 'ms');
    el.innerHTML = '<p class="toast-text"></p><span class="toast-bar" aria-hidden="true"></span>';
    el.querySelector('.toast-text').textContent = message;
    stack.appendChild(el);

    let remaining = TOAST_MS;
    let started = Date.now();
    const close = () => {
      el.classList.add('is-leaving');
      setTimeout(() => el.remove(), 250);
    };
    let timer = setTimeout(close, remaining);
    el.addEventListener('mouseenter', () => {
      clearTimeout(timer);
      remaining -= Date.now() - started;
      el.classList.add('is-paused');
    });
    el.addEventListener('mouseleave', () => {
      started = Date.now();
      timer = setTimeout(close, remaining);
      el.classList.remove('is-paused');
    });
  }

  /* Melding voor de volgende pagina, bijvoorbeeld "Opgeslagen" na terugkeren naar het overzicht. */
  function toastAfterNavigation(message, kind = 'success') {
    try {
      sessionStorage.setItem(PENDING_KEY, JSON.stringify({ message, kind }));
    } catch (e) {
      // sessionStorage niet beschikbaar: de melding vervalt
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    try {
      const raw = sessionStorage.getItem(PENDING_KEY);
      if (!raw) return;
      sessionStorage.removeItem(PENDING_KEY);
      const pending = JSON.parse(raw);
      if (pending && pending.message) toast(String(pending.message), pending.kind === 'error' ? 'error' : 'success');
    } catch (e) {
      // ongeldige of geblokkeerde opslag: niets tonen
    }
  });

  window.toast = toast;
  window.toastAfterNavigation = toastAfterNavigation;
})();
