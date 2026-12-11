/**
 * Data Beheer Systeem — koppeling met de FastAPI-backend via api/wiki.php.
 * De browser praat niet rechtstreeks met de backend: de PHP-gateway controleert rollen,
 * vertrouwelijkheid, DLP en de controle-workflow. Gebruiker en CSRF-token komen uit <meta>-tags
 * (zie includes/head.php).
 */
(function () {
  const meta = (name, fallback) =>
    (document.querySelector(`meta[name="${name}"]`) || {}).content || fallback;

  const USER = meta('wiki-user', '');
  const CSRF = meta('csrf-token', '');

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

  /* Zelfde paden als de backend, maar via de gateway. Fout → Error met .data (de JSON van de server). */
  async function api(path, opts = {}) {
    let res;
    try {
      res = await fetch('api/wiki.php?r=' + encodeURIComponent(path), {
        credentials: 'same-origin',
        ...opts,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF, ...(opts.headers || {}) },
      });
    } catch (e) {
      throw new Error('De server is niet bereikbaar.');
    }
    const text = await res.text();
    let data = null;
    try { data = text ? JSON.parse(text) : null; } catch (e) { /* geen JSON */ }
    if (!res.ok) {
      const d = data && data.detail;
      const err = new Error(typeof d === 'string' ? d : d && d.message ? d.message : 'Fout ' + res.status);
      err.data = data;
      throw err;
    }
    return data;
  }

  /* multipart-upload met CSRF-token */
  async function upload(url, formData) {
    const res = await fetch(url, {
      method: 'POST', body: formData, credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF },
    });
    const data = await res.json().catch(() => null);
    if (!res.ok || (data && data.ok === false)) {
      throw new Error((data && (data.detail || data.message)) || 'Uploaden mislukt: ' + res.status);
    }
    return data;
  }

  function uploadImage(blob, name, pdfPage) {
    const fd = new FormData();
    fd.append('image', blob, name);
    if (pdfPage) fd.append('pdf_page', String(pdfPage));
    return upload('api/images.php', fd);
  }

  /* Meldingen bovenaan: zie assets/js/toast.js (op elke pagina geladen). */
  const toast = (message, kind) => window.toast(message, kind);

  /* Waar je na opslaan heen gaat: de pagina waar je vandaan kwam, anders het documentenoverzicht. */
  function returnUrl() {
    try {
      const ref = new URL(document.referrer);
      if (ref.origin === location.origin && !/\/(data-edit|login|logout)\.php$/.test(ref.pathname)) {
        return ref.href;
      }
    } catch (e) {
      // geen of ongeldige referrer
    }
    return 'data.php';
  }

  /* Laden: grijze balkjes met een lichtstreep zolang de gegevens onderweg zijn. */
  const SKELETON_WIDTHS = ['70%', '45%', '60%', '85%', '50%'];
  const skeletonBar = (width) => `<span class="skeleton" style="width:${width}"></span>`;

  function skeletonRows(cols, count = 6) {
    return Array.from({ length: count }, (_, row) =>
      '<tr class="skeleton-row" data-skeleton aria-hidden="true">'
      + Array.from({ length: cols }, (_, col) =>
        `<td>${skeletonBar(SKELETON_WIDTHS[(row + col) % SKELETON_WIDTHS.length])}</td>`).join('')
      + '</tr>').join('');
  }

  function skeletonItems(count = 4) {
    return Array.from({ length: count }, (_, i) =>
      `<li class="activity-item" data-skeleton aria-hidden="true">${skeletonBar(SKELETON_WIDTHS[i % SKELETON_WIDTHS.length])}</li>`).join('');
  }

  /* Na het laden komen rijen en items één voor één omhoog. --i bepaalt de vertraging (max. 12 stappen). */
  const popIn = (i) => `style="--i:${Math.min(i, 12)}"`;

  /* Velden op een geladen pagina laten invloeien; daarna de klasse weer weghalen. */
  function revealLoaded(el) {
    el.classList.add('just-loaded');
    setTimeout(() => el.classList.remove('just-loaded'), 800);
  }

  /* Na een fout geen eindeloze laadanimatie laten staan */
  function clearLoading() {
    document.querySelectorAll('[data-skeleton]').forEach((el) => el.remove());
    document.querySelectorAll('.is-loading').forEach((el) => el.classList.remove('is-loading'));
    document.querySelectorAll('[aria-busy="true"]').forEach((el) => el.setAttribute('aria-busy', 'false'));
  }

  function guard(fn) {
    return fn().catch((err) => { console.error(err); clearLoading(); toast(err.message, 'error'); });
  }

  function statusTags(p) {
    const tags = [];
    if (p.review_status === 'pending') tags.push(['Ter controle', 'tag-pending']);
    else if (p.review_status === 'rejected') tags.push(['Afgekeurd', 'tag-rejected']);
    if (p.in_wiki) tags.push(['In wiki', 'tag-approved']);
    else if (!p.review_status) tags.push([STATUS[p.status] || p.status, '']);
    if (p.visibility === 'restricted') tags.push(['Vertrouwelijk', 'tag-restricted']);
    return tags.map(([t, c]) => `<span class="tag ${c}">${esc(t)}</span>`).join('');
  }

  /* ---------- PDF lezen met pdf.js (geladen in data-edit.php) ---------- */
  const PDFJS_WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  const MAX_PDF_IMAGES = 40;

  /* Per pagina de tekst en of er een afbeelding (foto, screenshot, tekening) op staat. */
  async function readPdf(file) {
    if (!window.pdfjsLib) throw new Error('De PDF-lezer kon niet worden geladen.');
    pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
    const pdf = await pdfjsLib.getDocument({ data: await file.arrayBuffer() }).promise;
    const pages = [];
    for (let n = 1; n <= pdf.numPages; n++) {
      const page = await pdf.getPage(n);
      const content = await page.getTextContent();
      const text = content.items.map((it) => (it.str || '') + (it.hasEOL ? '\n' : ' ')).join('');
      pages.push({
        n,
        page,
        text: text.replace(/[ \t]+/g, ' ').replace(/ ?\n ?/g, '\n').trim(),
        hasImage: await pageHasImage(page),
      });
    }
    return pages;
  }

  /* Kleine plaatjes (logo's, iconen) tellen niet mee. */
  async function pageHasImage(page) {
    const ops = await page.getOperatorList();
    const O = pdfjsLib.OPS;
    for (let i = 0; i < ops.fnArray.length; i++) {
      const fn = ops.fnArray[i];
      const args = ops.argsArray[i] || [];
      if (fn === O.paintImageXObject || fn === O.paintImageXObjectRepeat) {
        const w = args[1], h = args[2];
        if (!w || !h || (w >= 120 && h >= 120)) return true;
      } else if (fn === O.paintInlineImageXObject) {
        const img = args[0] || {};
        if (!img.width || (img.width >= 120 && img.height >= 120)) return true;
      }
    }
    return false;
  }

  /* PDF-pagina als JPG, zodat de wiki en de AI-chat de pagina met de afbeelding kunnen tonen. */
  async function renderPdfPage(page) {
    const viewport = page.getViewport({ scale: 1.5 });
    const canvas = document.createElement('canvas');
    canvas.width = Math.floor(viewport.width);
    canvas.height = Math.floor(viewport.height);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    // intent 'print': geen requestAnimationFrame, dus het werkt ook als het tabblad op de achtergrond staat
    await page.render({ canvasContext: ctx, viewport, intent: 'print' }).promise;
    return new Promise((resolve, reject) => canvas.toBlob(
      (b) => (b ? resolve(b) : reject(new Error('De pagina kon niet als afbeelding worden opgeslagen.'))),
      'image/jpeg', 0.85));
  }

  /* ---------- Data-overzicht (data.php) ---------- */
  async function initList() {
    const body = $('documents-body');
    const empty = $('documents-empty');
    const sel = $('filter-label');
    const table = body.closest('table');

    function showLoading() {
      body.innerHTML = skeletonRows(5);
      empty.style.display = 'none';
      table.setAttribute('aria-busy', 'true');
    }

    showLoading();
    const labels = await api('/labels');
    labels.forEach((l) => sel.insertAdjacentHTML('beforeend', `<option>${esc(l)}</option>`));

    async function load() {
      showLoading();
      const q = new URLSearchParams({
        title: $('filter-title').value.trim(),
        label: sel.value,
        date: $('filter-date').value,
        user: $('filter-user').value.trim(),
      });
      const rows = await api('/documents/search?' + q);
      body.innerHTML = rows.map((p, i) => {
        const href = p.in_wiki || !p.can_edit ? `page.php?id=${p.id}` : `data-edit.php?id=${p.id}`;
        return `
        <tr class="pop-in" ${popIn(i)}>
          <td><a href="${href}">${esc(p.title)}</a></td>
          <td>${(p.labels || []).map((l) => `<span class="tag">${esc(l)}</span>`).join('')}
              ${statusTags(p)}</td>
          <td>${esc(p.last_edited_by || p.author)}</td>
          <td>${fmt(p.updated_at)}</td>
          <td>
            ${p.can_edit ? `<a class="link-edit" href="data-edit.php?id=${p.id}">Bewerken</a>` : ''}
            ${p.can_delete ? `<a class="link-delete" href="#" data-del="${p.id}">Verwijderen</a>` : ''}
          </td>
        </tr>`;
      }).join('');
      empty.style.display = rows.length ? 'none' : 'block';
      table.setAttribute('aria-busy', 'false');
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
    const reviewerSel = $('doc-reviewer');
    let page = null;
    let labels = [];
    const backTo = returnUrl();

    // Velden tonen een laadanimatie tot de keuzelijsten en (bij bewerken) het document binnen zijn
    const layout = $('edit-form').closest('.layout-side') || document.body;
    layout.classList.add('is-loading');
    layout.setAttribute('aria-busy', 'true');

    /* Toegang en controleur */
    const editMeta = await api('/meta/edit');
    $('access-departments').innerHTML = editMeta.departments.map((d) =>
      `<label><input type="checkbox" name="access-dep" value="${d.id}"> ${esc(d.name)}</label>`).join('')
      || '<span class="form-hint">Nog geen afdelingen.</span>';
    $('access-users').innerHTML = editMeta.users.filter((u) => u.username !== USER).map((u) =>
      `<label><input type="checkbox" name="access-user" value="${esc(u.username)}"> ${esc(u.name)}</label>`).join('')
      || '<span class="form-hint">Nog geen andere gebruikers.</span>';
    const canPublish = !!editMeta.can_publish;
    const firstOption = canPublish
      ? 'Geen controle: direct publiceren'
      : (editMeta.reviewers.length ? 'Kies een controleur…' : 'Geen controleur beschikbaar');
    reviewerSel.innerHTML = `<option value="">${firstOption}</option>` + editMeta.reviewers.map((r) =>
      `<option value="${esc(r.username)}">${esc(r.name)}</option>`).join('');
    if (editMeta.default_reviewer) reviewerSel.value = editMeta.default_reviewer;
    if (canPublish) {
      $('reviewer-hint').textContent = 'Je rol mag direct publiceren: het document komt meteen in de wiki '
        + 'en wordt geïndexeerd voor de AI. Kies een controleur als iemand het eerst moet nakijken.';
    } else if (!editMeta.reviewers.length) {
      $('reviewer-hint').textContent = 'Er is nog geen andere gebruiker met een rol die mag controleren. '
        + 'Vraag een beheerder om er een in te stellen (Beheer → Gebruikers).';
    }

    const visibility = () => document.querySelector('input[name="visibility"]:checked').value;
    const checked = (name) => [...document.querySelectorAll(`input[name="${name}"]:checked`)].map((i) => i.value);
    const showPickers = () => { $('access-pickers').hidden = visibility() !== 'restricted'; };
    document.querySelectorAll('input[name="visibility"]').forEach((r) => r.addEventListener('change', showPickers));

    function access() {
      return { visibility: visibility(), users: checked('access-user'), departments: checked('access-dep').map(Number) };
    }

    function fillGovernance(g) {
      document.querySelector(`input[name="visibility"][value="${g.visibility}"]`).checked = true;
      document.querySelectorAll('input[name="access-dep"]').forEach((i) => { i.checked = g.departments.includes(Number(i.value)); });
      document.querySelectorAll('input[name="access-user"]').forEach((i) => { i.checked = g.users.includes(i.value); });
      document.querySelectorAll('input[name="visibility"], #access-pickers input').forEach((i) => { i.disabled = !g.can_change_access; });
      $('access-locked').hidden = g.can_change_access;
      showPickers();

      const r = g.review;
      if (r && r.status === 'pending' && [...reviewerSel.options].some((o) => o.value === r.reviewer)) {
        reviewerSel.value = r.reviewer;
      }
      let text = 'Nog niet ter controle aangeboden';
      if (r && r.status === 'pending') {
        text = `Wacht op controle door ${r.reviewer_name} (v${r.version}).`
          + (g.in_wiki ? ' De vorige goedgekeurde versie blijft in de wiki staan.' : '');
      } else if (r && r.status === 'rejected') {
        text = `Afgekeurd door ${r.reviewer_name}: ${r.note || ''}`;
      } else if (g.in_wiki) {
        text = 'Goedgekeurd' + (g.approved_by ? ' door ' + g.approved_by : '')
          + ' — staat in de wiki en is geïndexeerd voor de AI.';
      }
      const el = $('meta-review');
      el.innerHTML = esc(text) + (g.in_wiki ? ` <a href="page.php?id=${page.id}">Bekijk in wiki</a>` : '');
      el.classList.toggle('is-empty', !r && !g.in_wiki);
      el.classList.toggle('is-rejected', !!r && r.status === 'rejected');
    }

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
      if (p.governance) fillGovernance(p.governance);
    }

    function dlpMessage(d) {
      return d.message + '\n\n' + d.findings.map((f) => `• ${f.label} (${f.count}×)`).join('\n')
        + '\n\nKlik op Annuleren om eerst de toegang te beperken (Vertrouwelijk) of de gegevens te verwijderen.'
        + '\nKlik op OK als deze gegevens met alle medewerkers gedeeld mogen worden. Je bevestiging wordt vastgelegd.';
    }

    /* Opslaan = ter controle aanbieden; publiceren en indexeren doet de controleur.
       Een rol met "Geen controle" publiceert direct als er geen controleur is gekozen. */
    async function save() {
      const title = titleEl.value.trim();
      const content = area.value;
      if (!title || !content.trim()) throw new Error('Vul een titel en inhoud in.');
      if (!reviewerSel.value && !canPublish) throw new Error('Kies een controleur.');
      const body = { title, content, labels, access: access(), reviewer: reviewerSel.value };
      const send = () => api(page ? '/pages/' + page.id : '/pages', {
        method: page ? 'PUT' : 'POST',
        body: JSON.stringify(body),
      });
      let res;
      try {
        res = await send();
      } catch (err) {
        const d = err.data && err.data.detail;
        if (!d || d.code !== 'dlp') throw err;
        if (!confirm(dlpMessage(d))) {
          throw new Error('Niet opgeslagen. Kies "Vertrouwelijk" en selecteer wie het document mag zien, of verwijder de gevoelige gegevens.');
        }
        body.dlp_ack = true;
        res = await send();
      }
      const isNew = !page;
      fill(res);
      if (isNew) history.replaceState(null, '', 'data-edit.php?id=' + res.id);
      return res;
    }

    /* bestandenlijst onder het formulier */
    const filesBox = document.createElement('div');
    filesBox.style.marginTop = '1rem';
    $('edit-form').appendChild(filesBox);
    const fileUrl = (n) => 'api/wiki.php?r=' + encodeURIComponent(`/pages/${page.id}/files/` + encodeURIComponent(n));
    async function renderFiles() {
      if (!page) { filesBox.innerHTML = ''; return; }
      const names = await api(`/pages/${page.id}/files`);
      filesBox.innerHTML = names.length
        ? '<strong>Bestanden</strong><ul>' + names.map((n) =>
            `<li><a href="${fileUrl(n)}" target="_blank">${esc(n)}</a></li>`
          ).join('') + '</ul>'
        : '';
    }

    /* Opslaan en ter controle aanbieden */
    $('edit-form').addEventListener('submit', (e) => {
      e.preventDefault();
      guard(async () => {
        const res = await save();
        window.toastAfterNavigation(res.notice || 'Opgeslagen.');
        location.href = backTo;
      });
    });

    /* + Voeg bestand toe (upload naar de FastAPI-backend, via de gateway) */
    $('add-file-btn').addEventListener('click', () => $('file-input').click());
    $('file-input').addEventListener('change', (e) => {
      const f = e.target.files[0];
      if (!f) return;
      guard(async () => {
        await save();
        const fd = new FormData();
        fd.append('file', f);
        await upload('api/wiki.php?r=' + encodeURIComponent(`/pages/${page.id}/files`), fd);
        e.target.value = '';
        await renderFiles();
      });
    });

    /* Afbeelding uploaden en als ![omschrijving](api/images.php?id=N) in de tekst zetten */
    $('image-input').addEventListener('change', (e) => {
      const f = e.target.files[0];
      if (!f) return;
      guard(async () => {
        const alt = prompt('Korte omschrijving van de afbeelding (helpt de AI-chat om hem te vinden):',
          f.name.replace(/\.[^.]+$/, ''));
        if (alt === null) { e.target.value = ''; return; }
        const img = await uploadImage(f, f.name);
        const tag = `![${alt.replace(/[[\]\n]/g, ' ').trim()}](${img.url})`;
        area.focus();
        area.setRangeText(tag, area.selectionStart, area.selectionEnd, 'end');
        e.target.value = '';
      });
    });

    /* PDF naar deze PHP-server; daarna tekst en pagina's met afbeeldingen in dit document zetten
       en ter controle aanbieden. Na goedkeuring wordt het geïndexeerd voor de AI. */
    const pdfForm = $('pdf-upload-form');
    if (pdfForm) {
      const pdfInput = $('pdf-input');
      const pdfBtn = $('upload-pdf-btn');
      const pdfMax = Number(pdfForm.getAttribute('data-max-bytes')) || (10 * 1024 * 1024);

      function showUploadStatus(kind, text) {
        const el = $('upload-status');
        el.hidden = false;
        el.className = 'upload-status is-' + kind;
        el.textContent = text;
      }

      pdfBtn.disabled = true;
      pdfInput.addEventListener('change', () => {
        const f = pdfInput.files[0];
        if (!f) {
          pdfBtn.disabled = true;
          $('upload-status').hidden = true;
          return;
        }
        if (!f.name.toLowerCase().endsWith('.pdf')) {
          pdfInput.value = '';
          pdfBtn.disabled = true;
          showUploadStatus('error', 'Dit is geen PDF-bestand. Kies een bestand dat op .pdf eindigt.');
          return;
        }
        if (f.size > pdfMax) {
          pdfInput.value = '';
          pdfBtn.disabled = true;
          showUploadStatus('error', 'Dit PDF-bestand is te groot.');
          return;
        }
        pdfBtn.disabled = false;
        showUploadStatus('info', f.name + ' is geselecteerd. Klik op Uploaden.');
      });

      pdfForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = pdfInput.files[0];
        if (!f) {
          showUploadStatus('error', 'Selecteer eerst een PDF-bestand.');
          return;
        }
        if (!reviewerSel.value && !canPublish) {
          showUploadStatus('error', 'Kies eerst een controleur bij "Toegang en controle".');
          return;
        }
        pdfBtn.disabled = true;
        showUploadStatus('info', 'PDF wordt geüpload…');
        try {
          const data = await upload(pdfForm.action, new FormData(pdfForm));
          if (!data || !data.ok) throw new Error((data && data.message) || 'Uploaden is mislukt.');
          pdfInput.value = '';
          showUploadStatus('info', 'PDF opgeslagen. Tekst wordt gelezen…');

          const pages = await readPdf(f);
          if (!pages.some((p) => p.text)) {
            showUploadStatus('error', 'De PDF is opgeslagen, maar er is geen tekst in gevonden (misschien een scan). Er is niets toegevoegd.');
            return;
          }

          const base = f.name.replace(/\.pdf$/i, '');
          const blocks = [];
          let images = 0;
          for (const p of pages) {
            let block = `[Pagina ${p.n}]`;
            if (p.hasImage && images < MAX_PDF_IMAGES) {
              showUploadStatus('info', `Pagina ${p.n} van ${pages.length} bevat een afbeelding en wordt opgeslagen…`);
              const img = await uploadImage(await renderPdfPage(p.page), `${base}-pagina-${p.n}.jpg`, p.n);
              block += `\n![${base.replace(/[[\]]/g, ' ')} pagina ${p.n}](${img.url})`;
              images++;
            }
            if (p.text) block += '\n' + p.text;
            if (block.includes('\n')) blocks.push(block);
          }
          const text = blocks.join('\n\n');
          if (!titleEl.value.trim()) titleEl.value = base;
          area.value = area.value.trim() ? area.value.trimEnd() + '\n\n' + text : text;

          showUploadStatus('info', 'Tekst toegevoegd. Bezig met opslaan…');
          const res = await save();
          await renderFiles();
          showUploadStatus('success', `De PDF "${f.name}" is toegevoegd`
            + (images ? ` (met ${images} pagina('s) met afbeeldingen)` : '') + '. ' + (res.notice || ''));
        } catch (err) {
          console.error(err);
          showUploadStatus('error', err.message || 'Uploaden is mislukt.');
          pdfBtn.disabled = pdfInput.files.length === 0;
        }
      });
    }

    /* Labels */
    $('label-form').addEventListener('submit', (e) => {
      e.preventDefault();
      const input = $('new-label');
      const v = input.value.trim();
      if (v && !labels.includes(v)) { labels.push(v); renderLabels(); }
      input.value = '';
    });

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
      insertImage: () => $('image-input').click(),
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
    } else {
      showPickers();
    }
    layout.classList.remove('is-loading');
    layout.setAttribute('aria-busy', 'false');
    revealLoaded(layout);
    if (id) await renderFiles();
  }

  /* ---------- Dashboard (dashboard.php) ---------- */
  async function initDashboard() {
    $('activity-list').innerHTML = skeletonItems(5);
    $('important-docs').innerHTML = skeletonItems(4);
    $('activity-empty').style.display = 'none';
    $('docs-empty').style.display = 'none';

    const s = await api('/stats');
    [['stat-documents', s.documents], ['stat-users', s.users], ['stat-labels', s.labels]].forEach(([statId, value], i) => {
      const el = $(statId);
      el.textContent = value;
      el.classList.add('pop-in');
      el.style.setProperty('--i', i);
    });

    const act = await api('/activity?limit=6');
    $('activity-list').innerHTML = act.map((a, i) => `
      <li class="activity-item pop-in" ${popIn(i)}>
        <span><a href="page.php?id=${a.page_id}">${esc(a.title)}</a> ${esc(a.action)} door ${esc(a.user)}</span>
        <span class="activity-time">${fmt(a.at)}</span>
      </li>`).join('');
    $('activity-empty').style.display = act.length ? 'none' : 'block';

    let docs = await api('/documents/important');
    if (!docs.length) {
      docs = (await api('/documents/search')).filter((d) => d.in_wiki).slice(0, 6);
    }
    $('important-docs').innerHTML = docs.map((d, i) => `
      <li class="doc-item pop-in" ${popIn(i)}>
        <a href="page.php?id=${d.id}">${esc(d.title)}</a>
        <span class="doc-meta">${esc((d.labels || []).join(', ') || d.author)}</span>
      </li>`).join('');
    $('docs-empty').style.display = docs.length ? 'none' : 'block';
  }

  /* ---------- Instellingen (settings.php) ---------- */
  async function initSettings() {
    const form = $('settings-form');
    form.classList.add('is-loading');
    form.setAttribute('aria-busy', 'true');
    const u = await api('/users/' + encodeURIComponent(USER));
    form.classList.remove('is-loading');
    form.setAttribute('aria-busy', 'false');
    revealLoaded(form);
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
        toast('Instellingen opgeslagen.');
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
