/**
 * Data Beheer Systeem — koppeling met de FastAPI-backend.
 * Adres, klant en gebruiker komen uit <meta>-tags (zie includes/head.php en includes/config.php).
 */
(function () {
  const meta = (name, fallback) =>
    (document.querySelector(`meta[name="${name}"]`) || {}).content || fallback;

  const BACKEND = meta('wiki-backend', 'http://172.16.10.12:8000');
  const CLIENT = meta('wiki-client', 'addit');
  const USER = meta('wiki-user', 'admin');

  const $ = (id) => document.getElementById(id);
  const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const fmt = (d) => {
    if (!d) return '—';
    const iso = /([zZ]|[+-]\d\d:?\d\d)$/.test(d) ? d : d + 'Z';
    const t = new Date(iso);
    return isNaN(t) ? '—' : t.toLocaleString('nl-NL');
  };
  const STATUS = { concept: 'concept', reviewed: 'gecontroleerd', published: 'gepubliceerd' };

  async function api(path, opts = {}) {
    let res;
    try {
      res = await fetch(BACKEND + path, { headers: { 'Content-Type': 'application/json' }, ...opts });
    } catch (e) {
      throw new Error('Backend niet bereikbaar (controleer adres en CORS).');
    }
    const text = await res.text();
    let data = null;
    try { data = text ? JSON.parse(text) : null; } catch (e) { /* geen JSON */ }
    if (!res.ok) {
      const d = data && data.detail;
      throw new Error(typeof d === 'string' ? d : d ? JSON.stringify(d) : 'Fout ' + res.status);
    }
    return data;
  }

  function guard(fn) {
    return fn().catch((err) => { console.error(err); alert('Fout: ' + err.message); });
  }

  /* ---------- Data-overzicht (data.php) ---------- */
  async function initList() {
    const body = $('documents-body');
    const empty = $('documents-empty');
    const sel = $('filter-label');

    const labels = await api('/labels?client=' + CLIENT);
    labels.forEach((l) => sel.insertAdjacentHTML('beforeend', `<option>${esc(l)}</option>`));

    async function load() {
      const q = new URLSearchParams({
        client: CLIENT,
        title: $('filter-title').value.trim(),
        label: sel.value,
        date: $('filter-date').value,
        user: $('filter-user').value.trim(),
      });
      const rows = await api('/documents/search?' + q);
      body.innerHTML = rows.map((p) => `
        <tr>
          <td><a href="data-edit.php?id=${p.id}">${esc(p.title)}</a></td>
          <td>${(p.labels || []).map((l) => `<span class="tag">${esc(l)}</span>`).join('')}
              <span class="tag">${esc(STATUS[p.status] || p.status)}</span></td>
          <td>${esc(p.last_edited_by || p.author)}</td>
          <td>${fmt(p.updated_at)}</td>
          <td>
            <a class="link-edit" href="data-edit.php?id=${p.id}">Bewerken</a>
            <a class="link-delete" href="#" data-del="${p.id}">Verwijderen</a>
          </td>
        </tr>`).join('');
      empty.style.display = rows.length ? 'none' : 'block';
    }

    $('filter-form').addEventListener('submit', (e) => { e.preventDefault(); guard(load); });
    body.addEventListener('click', (e) => {
      const id = e.target.getAttribute('data-del');
      if (!id) return;
      e.preventDefault();
      if (!confirm('Dit document verwijderen?')) return;
      guard(async () => { await api('/pages/' + id, { method: 'DELETE' }); await load(); });
    });
    await load();
  }

  /* ---------- Data bewerken (data-edit.php) ---------- */
  async function initEdit() {
    const id = new URLSearchParams(location.search).get('id');
    const area = $('doc-content');
    const titleEl = $('doc-title');
    const labelsBox = $('labels-list');
    let page = null;
    let labels = [];

    function renderLabels() {
      labelsBox.innerHTML = '';
      labels.forEach((l) => {
        const chip = document.createElement('span');
        chip.className = 'label-chip';
        chip.innerHTML = `${esc(l)} <button type="button" aria-label="Verwijder label">&times;</button>`;
        chip.querySelector('button').addEventListener('click', () => {
          labels = labels.filter((x) => x !== l);
          renderLabels();
        });
        labelsBox.appendChild(chip);
      });
    }

    function setMeta(metaId, value) {
      const el = $(metaId);
      el.textContent = value || '—';
      el.classList.toggle('is-empty', !value);
    }

    function fill(p) {
      page = p;
      titleEl.value = p.title;
      area.value = p.content;
      labels = [...(p.labels || [])];
      renderLabels();
      setMeta('meta-created-by', p.author);
      setMeta('meta-edited-by', p.last_edited_by || p.author);
      setMeta('meta-created-at', fmt(p.created_at));
      setMeta('meta-filesize', p.file_size + ' bytes');
      setMeta('meta-version', 'v' + p.version + ' · ' + (STATUS[p.status] || p.status) +
        (p.indexed ? ' · geïndexeerd' : ''));
    }

    async function save() {
      const title = titleEl.value.trim();
      const content = area.value;
      if (!title || !content.trim()) throw new Error('Vul een titel en inhoud in.');
      if (page) {
        fill(await api('/pages/' + page.id, {
          method: 'PUT',
          body: JSON.stringify({ title, content, labels, last_edited_by: USER }),
        }));
      } else {
        const created = await api('/pages', {
          method: 'POST',
          body: JSON.stringify({ client: CLIENT, title, content, author: USER, owner: USER, labels }),
        });
        fill(await api('/pages/' + created.id, {
          method: 'PUT',
          body: JSON.stringify({ title, content, labels, last_edited_by: USER }),
        }));
        history.replaceState(null, '', 'data-edit.php?id=' + created.id);
      }
      return page;
    }

    /* bestandenlijst onder het formulier */
    const filesBox = document.createElement('div');
    filesBox.style.marginTop = '1rem';
    $('edit-form').appendChild(filesBox);
    async function renderFiles() {
      if (!page) { filesBox.innerHTML = ''; return; }
      const names = await api(`/pages/${page.id}/files`);
      filesBox.innerHTML = names.length
        ? '<strong>Bestanden</strong><ul>' + names.map((n) =>
            `<li><a href="${BACKEND}/pages/${page.id}/files/${encodeURIComponent(n)}" target="_blank">${esc(n)}</a></li>`
          ).join('') + '</ul>'
        : '';
    }

    /* Wijzigingen opslaan */
    $('edit-form').addEventListener('submit', (e) => {
      e.preventDefault();
      guard(async () => { await save(); await renderFiles(); alert('Opgeslagen.'); });
    });

    /* + Voeg bestand toe */
    $('add-file-btn').addEventListener('click', () => $('file-input').click());
    $('file-input').addEventListener('change', (e) => {
      const f = e.target.files[0];
      if (!f) return;
      guard(async () => {
        await save();
        const fd = new FormData();
        fd.append('file', f);
        const res = await fetch(`${BACKEND}/pages/${page.id}/files`, { method: 'POST', body: fd });
        if (!res.ok) throw new Error('Uploaden mislukt: ' + res.status);
        e.target.value = '';
        await renderFiles();
      });
    });

    /* Labels */
    $('label-form').addEventListener('submit', (e) => {
      e.preventDefault();
      const input = $('new-label');
      const v = input.value.trim();
      if (v && !labels.includes(v)) { labels.push(v); renderLabels(); }
      input.value = '';
    });

    /* Indexeren voor AI: opslaan, publiceren en indexeren */
    $('index-btn').addEventListener('click', () => guard(async () => {
      await save();
      await api('/pages/' + page.id, {
        method: 'PUT',
        body: JSON.stringify({ status: 'published', last_edited_by: USER }),
      });
      await api(`/pages/${page.id}/index`, { method: 'POST' });
      fill(await api('/pages/' + page.id));
      alert('Gepubliceerd en geïndexeerd voor de AI.');
    }));

    /* Opmaakknoppen (inhoud is platte tekst, dus Markdown-tekens) */
    function surround(before, after) {
      const s = area.selectionStart, e = area.selectionEnd;
      area.setRangeText(before + area.value.slice(s, e) + after, s, e, 'end');
      area.focus();
    }
    function prefixLines(make) {
      const s = area.selectionStart, e = area.selectionEnd;
      const start = area.value.lastIndexOf('\n', s - 1) + 1;
      let end = area.value.indexOf('\n', e);
      if (end === -1) end = area.value.length;
      const block = area.value.slice(start, end).split('\n').map(make).join('\n');
      area.setRangeText(block, start, end, 'end');
      area.focus();
    }
    const cmds = {
      bold: () => surround('**', '**'),
      italic: () => surround('*', '*'),
      underline: () => surround('<u>', '</u>'),
      insertUnorderedList: () => prefixLines((l) => '- ' + l),
      insertOrderedList: () => prefixLines((l, i) => `${i + 1}. ` + l),
      createLink: () => { const u = prompt('Link (https://...):'); if (u) surround('[', `](${u})`); },
      insertImage: () => { const u = prompt('Afbeeldings-URL (https://...):'); if (u) surround('![', `](${u})`); },
    };
    document.querySelectorAll('.toolbar-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const fn = cmds[btn.getAttribute('data-cmd')];
        area.focus();
        if (fn) fn();
      });
    });

    if (id) {
      fill(await api('/pages/' + id));
      await renderFiles();
    }
  }

  /* ---------- Dashboard (dashboard.php) ---------- */
  async function initDashboard() {
    const s = await api('/stats?client=' + CLIENT);
    $('stat-documents').textContent = s.documents;
    $('stat-users').textContent = s.users;
    $('stat-labels').textContent = s.labels;

    const act = await api(`/activity?client=${CLIENT}&limit=6`);
    $('activity-list').innerHTML = act.map((a) => `
      <li class="activity-item">
        <span><a href="data-edit.php?id=${a.page_id}">${esc(a.title)}</a> ${esc(a.action)} door ${esc(a.user)}</span>
        <span class="activity-time">${fmt(a.at)}</span>
      </li>`).join('');
    $('activity-empty').style.display = act.length ? 'none' : 'block';

    let docs = await api('/documents/important?client=' + CLIENT);
    if (!docs.length) {
      docs = (await api('/documents/search?client=' + CLIENT))
        .filter((d) => d.status === 'published').slice(0, 6);
    }
    $('important-docs').innerHTML = docs.map((d) => `
      <li class="doc-item">
        <a href="data-edit.php?id=${d.id}">${esc(d.title)}</a>
        <span class="doc-meta">${esc((d.labels || []).join(', ') || d.author)}</span>
      </li>`).join('');
    $('docs-empty').style.display = docs.length ? 'none' : 'block';
  }

  /* ---------- Instellingen (settings.php) ---------- */
  async function initSettings() {
    const form = $('settings-form');
    const u = await api('/users/' + encodeURIComponent(USER));
    $('name').value = u.name || '';
    $('email').value = u.email || '';
    $('role').value = u.role || '';
    $('company').value = u.company || '';
    form.elements.email_notifications.checked = !!u.email_notifications;
    form.elements.dark_mode.checked = !!u.dark_mode;
    $('language').value = u.language || 'nl';

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      guard(async () => {
        await api('/users/' + encodeURIComponent(USER), {
          method: 'PUT',
          body: JSON.stringify({
            name: $('name').value, email: $('email').value,
            role: $('role').value, company: $('company').value,
            email_notifications: form.elements.email_notifications.checked ? 1 : 0,
            dark_mode: form.elements.dark_mode.checked ? 1 : 0,
            language: $('language').value,
          }),
        });
        const cur = $('current-password').value;
        const nw = $('new-password').value;
        const cf = $('confirm-password').value;
        if (cur || nw || cf) {
          if (nw !== cf) throw new Error('De nieuwe wachtwoorden komen niet overeen.');
          await api(`/users/${encodeURIComponent(USER)}/password`, {
            method: 'POST',
            body: JSON.stringify({ current_password: cur, new_password: nw }),
          });
          $('current-password').value = $('new-password').value = $('confirm-password').value = '';
        }
        alert('Instellingen opgeslagen.');
      });
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    // Annuleren-knoppen
    document.querySelectorAll('[data-cancel]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        window.location.href = btn.getAttribute('data-cancel') || 'data.php';
      });
    });

    if ($('documents-body')) guard(initList);
    else if ($('edit-form')) guard(initEdit);
    else if ($('stat-documents')) guard(initDashboard);
    else if ($('settings-form')) guard(initSettings);
  });
})();
