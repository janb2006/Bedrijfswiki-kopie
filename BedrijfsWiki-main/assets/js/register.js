/**
 * Wizard "Bedrijf registreren" (register.php).
 * Stappen schuiven in en uit, elke stap wordt gecontroleerd voordat je verder kunt,
 * de website wordt herkend (Addit / Nedinsco) en een gekozen stijl is meteen te zien.
 * De server controleert alles nog een keer (includes/company.php).
 */
(function () {
  const data = JSON.parse(document.getElementById('register-data').textContent);
  const form = document.getElementById('register-form');
  const steps = [...form.querySelectorAll('.wizard-step')];
  const labels = [...document.querySelectorAll('[data-step-label]')];
  const progress = document.getElementById('register-progress-bar');
  const root = document.documentElement;
  const fontLink = document.querySelector('link[href^="https://fonts.googleapis.com/css2"]');
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const LAST_INPUT_STEP = 5;
  // Minimale wachtwoordlengte uit het minlength-attribuut (PASSWORD_MIN_LENGTH in includes/config.php)
  const PW_MIN = form.elements.password.minLength > 0 ? form.elements.password.minLength : 12;
  let current = 1;
  let detected = null;
  let chosenTheme = data.saved;
  let themeTouched = false;

  const $ = (id) => document.getElementById(id);
  const value = (name) => form.elements[name].value.trim();

  /* ---------- Stappen ---------- */
  function showStep(next) {
    if (next === current) return;
    const forward = next > current;
    const from = steps[current - 1];
    const to = steps[next - 1];

    from.classList.remove('is-active', 'enter-forward', 'enter-back');
    from.classList.add(forward ? 'leave-forward' : 'leave-back');
    setTimeout(() => {
      from.hidden = true;
      from.classList.remove('leave-forward', 'leave-back');
    }, 220);

    setTimeout(() => {
      to.hidden = false;
      to.classList.add('is-active', forward ? 'enter-forward' : 'enter-back');
      const focusable = to.querySelector('input, button.btn-primary, a.btn-primary');
      if (focusable) focusable.focus({ preventScroll: true });
    }, 200);

    current = next;
    labels.forEach((li, i) => {
      li.classList.toggle('is-current', i + 1 === next);
      li.classList.toggle('is-done', i + 1 < next);
    });
    progress.style.width = Math.min(100, ((next - 1) / (LAST_INPUT_STEP - 1)) * 100) + '%';

    if (next === 4) renderThemes();
    if (next === 5) renderSummary();
  }

  /* ---------- Controle per stap ---------- */
  function fieldError(name, message) {
    const input = form.elements[name];
    input.classList.add('is-invalid');
    let hint = input.parentElement.querySelector('.field-error');
    if (!hint) {
      hint = document.createElement('p');
      hint.className = 'field-error';
      input.insertAdjacentElement('afterend', hint);
    }
    hint.textContent = message;
    input.addEventListener('input', () => {
      input.classList.remove('is-invalid');
      hint.remove();
    }, { once: true });
    return false;
  }

  function hostOf(website) {
    try {
      return new URL(/^https?:\/\//i.test(website) ? website : 'https://' + website).hostname.toLowerCase();
    } catch (e) {
      return '';
    }
  }

  function validate(step) {
    let ok = true;
    if (step === 2) {
      if (value('company_name').length < 2) ok = fieldError('company_name', 'Vul de naam van je bedrijf in.');
      if (!/^[a-z0-9.-]+\.[a-z]{2,}$/.test(hostOf(value('website')))) ok = fieldError('website', 'Vul een geldige website in, bijvoorbeeld www.jouwbedrijf.nl.') && ok;
    }
    if (step === 3) {
      if (!value('admin_name')) ok = fieldError('admin_name', 'Vul je naam in.');
      if (!/^[A-Za-z0-9._@-]{2,100}$/.test(value('username'))) ok = fieldError('username', 'Alleen letters, cijfers en . _ @ - (minimaal 2 tekens).') && ok;
      if (!form.elements.email.checkValidity() || !value('email')) ok = fieldError('email', 'Vul een geldig e-mailadres in.') && ok;
      if ([...form.elements.password.value].length < PW_MIN) ok = fieldError('password', 'Minimaal ' + PW_MIN + ' tekens.') && ok;
      else if (form.elements.password.value !== form.elements.password_repeat.value) ok = fieldError('password_repeat', 'De wachtwoorden zijn niet hetzelfde.') && ok;
    }
    if (!ok) {
      const card = steps[step - 1];
      card.classList.remove('shake');
      void card.offsetWidth; // animatie opnieuw starten
      card.classList.add('shake');
    }
    return ok;
  }

  form.addEventListener('click', (e) => {
    if (e.target.closest('[data-next]') && validate(current)) showStep(current + 1);
    if (e.target.closest('[data-prev]')) showStep(current - 1);
  });

  // Enter in een veld = volgende stap (niet meteen versturen)
  form.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT' && current < LAST_INPUT_STEP) {
      e.preventDefault();
      if (validate(current)) showStep(current + 1);
    }
  });

  /* ---------- Website herkennen ---------- */
  function detect() {
    const host = hostOf(value('website'));
    detected = null;
    for (const [key, company] of Object.entries(data.known)) {
      if (company.hosts.some((d) => host === d || host.endsWith('.' + d))) detected = key;
    }
    const match = $('company-match');
    if (detected) {
      const theme = data.themes[detected];
      $('company-match-title').textContent = data.known[detected].name + ' herkend';
      const logo = $('company-match-logo');
      logo.hidden = !theme.logo;
      if (theme.logo) logo.src = theme.logo;
      if (match.hidden) {
        match.hidden = false;
        match.classList.remove('pop');
        void match.offsetWidth;
        match.classList.add('pop');
      }
      if (!themeTouched) chosenTheme = detected;
    } else {
      match.hidden = true;
      // Geen bekend bedrijf meer: een eerder voorgestelde huisstijl terugzetten naar een algemene stijl
      const saved = data.themes[data.saved];
      if (!themeTouched && data.themes[chosenTheme].company) {
        chosenTheme = saved && !saved.company ? data.saved : 'donker';
      }
    }
  }
  form.elements.website.addEventListener('input', detect);

  /* ---------- Wachtwoordmeter ---------- */
  form.elements.password.addEventListener('input', () => {
    const pw = form.elements.password.value;
    const len = [...pw].length;
    let score = 0;
    if (len >= PW_MIN) score++;
    if (len >= PW_MIN + 4) score++;
    if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
    if (/\d/.test(pw)) score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;
    const levels = ['Te kort', 'Zwak', 'Redelijk', 'Goed', 'Sterk', 'Heel sterk'];
    const bar = $('password-meter-bar');
    bar.style.width = (score / 5) * 100 + '%';
    bar.dataset.level = String(Math.min(score, 4));
    $('password-hint').textContent = len < PW_MIN ? 'Minimaal ' + PW_MIN + ' tekens.' : 'Sterkte: ' + levels[score];
  });

  /* ---------- Stijl kiezen, met live voorbeeld ---------- */
  function applyTheme(key) {
    const theme = data.themes[key];
    root.dataset.theme = key;
    if (fontLink && fontLink.getAttribute('href') !== theme.font) fontLink.setAttribute('href', theme.font);
  }

  function renderThemes() {
    const box = $('theme-choices');
    const choices = Object.entries(data.themes).filter(([, t]) => !t.company || t.company === detected);
    if (!choices.some(([key]) => key === chosenTheme)) chosenTheme = choices[0][0];
    box.innerHTML = '';
    choices.forEach(([key, t], i) => {
      const p = t.preview;
      const label = document.createElement('label');
      label.className = 'theme-option pop-in';
      label.style.setProperty('--i', i);
      label.innerHTML = `
        <input type="radio" name="theme" value="${key}" ${key === chosenTheme ? 'checked' : ''}>
        <span class="theme-preview" aria-hidden="true"
          style="--p-bg:${p.bg};--p-side:${p.side};--p-surface:${p.surface};--p-line:${p.line};--p-text:${p.text};--p-primary:${p.primary};--p-heading:${p.heading};--p-bar:${p.bar || 'transparent'}">
          <span class="tp-side"><span></span><span></span><span></span></span>
          <span class="tp-main"><span class="tp-title"></span><span class="tp-card"><span></span><span></span><span class="tp-btn"></span></span></span>
        </span>
        <span class="theme-info">
          <strong></strong>${t.company ? '<span class="tag">Jullie huisstijl</span>' : ''}
          <span class="theme-desc"></span>
        </span>`;
      label.querySelector('strong').textContent = t.name;
      label.querySelector('.theme-desc').textContent = t.description;
      box.appendChild(label);
    });
    applyTheme(chosenTheme);
  }

  $('theme-choices').addEventListener('change', (e) => {
    if (e.target.name !== 'theme') return;
    chosenTheme = e.target.value;
    themeTouched = true;
    applyTheme(chosenTheme);
  });

  /* ---------- Overzicht ---------- */
  function renderSummary() {
    const rows = [
      ['Bedrijf', value('company_name')],
      ['Website', value('website')],
      ['Beheerder', value('admin_name') + ' (' + value('username') + ')'],
      ['E-mailadres', value('email')],
      ['Stijl', data.themes[chosenTheme].name],
    ];
    const box = $('register-summary');
    box.innerHTML = '';
    rows.forEach(([label, text], i) => {
      const row = document.createElement('div');
      row.className = 'meta-field pop-in';
      row.style.setProperty('--i', i);
      const dt = document.createElement('dt');
      dt.className = 'meta-label';
      dt.textContent = label;
      const dd = document.createElement('dd');
      dd.className = 'meta-value';
      dd.textContent = text;
      row.append(dt, dd);
      box.appendChild(row);
    });
    $('register-error').hidden = true;
  }

  /* ---------- Afronden ---------- */
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (current !== LAST_INPUT_STEP) return;
    const button = $('register-submit');
    button.disabled = true;
    button.textContent = 'Bezig met registreren…';
    const body = {
      company_name: value('company_name'),
      website: value('website'),
      admin_name: value('admin_name'),
      username: value('username'),
      email: value('email'),
      password: form.elements.password.value,
      password_repeat: form.elements.password_repeat.value,
      theme: chosenTheme,
    };
    let res = null;
    let result = null;
    try {
      res = await fetch('register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify(body),
        credentials: 'same-origin',
      });
      result = await res.json();
    } catch (err) {
      result = { ok: false, step: LAST_INPUT_STEP, message: 'De server is niet bereikbaar. Probeer het opnieuw.' };
    }
    button.disabled = false;
    button.textContent = 'Registratie afronden';

    if (!result || !result.ok) {
      const message = (result && result.message) || 'Registreren is mislukt.';
      const step = (result && result.step) || LAST_INPUT_STEP;
      if (step < LAST_INPUT_STEP) {
        showStep(step);
        setTimeout(() => window.toast && window.toast(message, 'error'), 250);
      } else {
        const box = $('register-error');
        box.textContent = message;
        box.hidden = false;
      }
      return;
    }

    $('done-text').textContent = 'Welkom, ' + value('admin_name') + '. ' + value('company_name')
      + ' is geregistreerd en je bent ingelogd. Je gaat zo naar het dashboard.';
    progress.style.width = '100%';
    labels.forEach((li) => { li.classList.remove('is-current'); li.classList.add('is-done'); });
    showStep(6);
    if (window.toastAfterNavigation) window.toastAfterNavigation('Je bedrijfswiki staat klaar. Lees de Handleiding om te beginnen.');
    setTimeout(() => { location.href = result.redirect || 'dashboard.php'; }, 3200);
  });

  // Start: voortgang op 0 en de huidige stijl laten zien
  progress.style.width = '0%';
})();
