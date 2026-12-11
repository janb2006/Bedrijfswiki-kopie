/**
 * Instellingen → Vormgeving: stijl kiezen voor dit apparaat.
 * Aanklikken = voorbeeld (de hele pagina en het logo veranderen mee); opslaan zet een cookie,
 * die de server leest (includes/theme.php, themeEffective), zodat elke pagina meteen in die stijl laadt.
 * Per apparaat en niet per account: bij een demo logt iedereen in op hetzelfde account.
 */
(function () {
  const box = document.getElementById('theme-form');
  if (!box) return;

  const cookie = box.dataset.cookie;
  const root = document.documentElement;
  const fontLink = document.querySelector('link[href^="https://fonts.googleapis.com/css2"]');
  const brand = document.querySelector('.sidebar .brand');
  let saved = box.dataset.saved;

  const input = (key) => box.querySelector(`input[name="theme"][value="${key}"]`);
  const selected = () => box.querySelector('input[name="theme"]:checked');

  function apply(radio) {
    root.dataset.theme = radio.value;
    if (fontLink && fontLink.getAttribute('href') !== radio.dataset.font) fontLink.setAttribute('href', radio.dataset.font);

    let logo = brand && brand.querySelector('.brand-logo');
    if (radio.dataset.logo) {
      if (!logo && brand) {
        logo = document.createElement('img');
        brand.prepend(logo);
      }
      if (logo) {
        logo.src = radio.dataset.logo;
        logo.alt = radio.dataset.name;
        logo.className = 'brand-logo brand-logo-' + radio.value;
      }
    } else if (logo) {
      logo.remove();
    }

    const changed = radio.value !== saved;
    document.getElementById('theme-unsaved').hidden = !changed;
    document.getElementById('theme-reset').hidden = !changed;
    document.getElementById('theme-unsaved-name').textContent = radio.dataset.name;
  }

  box.addEventListener('change', (e) => {
    if (e.target.name === 'theme') apply(e.target);
  });

  document.getElementById('theme-reset').addEventListener('click', () => {
    const radio = input(saved);
    if (!radio) return;
    radio.checked = true;
    apply(radio);
  });

  document.getElementById('theme-save').addEventListener('click', () => {
    const radio = selected();
    if (!radio) return;
    // Een jaar bewaren, voor de hele site op dit apparaat
    document.cookie = `${cookie}=${encodeURIComponent(radio.value)}; path=/; max-age=${60 * 60 * 24 * 365}; SameSite=Lax`;
    saved = radio.value;
    box.querySelectorAll('.theme-in-use').forEach((tag) => {
      tag.hidden = tag.closest('.theme-option').querySelector('input').value !== saved;
    });
    apply(radio);
    if (window.toast) window.toast(`Stijl ${radio.dataset.name} opgeslagen op dit apparaat.`);
  });
})();
