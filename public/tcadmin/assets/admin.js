/* Admin portal: menu, confirmations, picture chooser, previews, text editor. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const { api, csrf } = document.body.dataset;

  /* Menu on phones */
  const menu = $('.menu'), side = $('#side');
  const toggle = open => { side.classList.toggle('open', open); menu.setAttribute('aria-expanded', open); };
  menu.addEventListener('click', ev => { ev.stopPropagation(); toggle(!side.classList.contains('open')); });
  document.addEventListener('click', ev => { if (!side.contains(ev.target)) toggle(false); });
  document.addEventListener('keydown', ev => { if (ev.key === 'Escape') toggle(false); });

  /* Ask before deleting */
  const ask = $('#ask');
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', ev => {
    if (f.dataset.ok) return;
    ev.preventDefault();
    $('p', ask).textContent = f.dataset.confirm;
    $('button[value=yes]', ask).textContent = f.dataset.yes || 'Delete';
    ask.returnValue = 'no';
    ask.onclose = () => { if (ask.returnValue === 'yes') { f.dataset.ok = 1; f.requestSubmit(); } };
    ask.showModal();
  }));
  /* Special dates: show only the boxes that belong to the chosen kind */
  const kind = $('#x-kind');
  if (kind) {
    const sync = () => $$('[data-when]').forEach(b => { b.hidden = !b.dataset.when.split(' ').includes(kind.value); });
    kind.addEventListener('change', sync);
    sync();
  }
  $$('[data-autosubmit]').forEach(i => i.addEventListener('change', () => i.files.length && i.form.requestSubmit()));

  /* Choose a picture from the library */
  const picker = $('#picker'), find = $('input', picker), grid = $('.pg', picker);
  let onPick = null, wait = 0;
  const fill = async q => {
    grid.textContent = 'Loading…';
    try {
      const list = await (await fetch(api + '?q=' + encodeURIComponent(q))).json();
      if (!Array.isArray(list)) throw new Error(list.error);
      grid.textContent = list.length ? '' : 'No pictures found.';
      for (const m of list) {
        const b = document.createElement('button'), i = document.createElement('img'), s = document.createElement('span');
        b.type = 'button'; i.src = m.thumb; i.alt = ''; i.loading = 'lazy'; s.textContent = m.title;
        b.append(i, s);
        b.onclick = () => { picker.close(); onPick(m); };
        grid.append(b);
      }
    } catch { grid.textContent = 'The pictures could not be loaded. Reload the page and try again.'; }
  };
  $('[data-x]', picker).onclick = () => picker.close();
  find.oninput = () => { clearTimeout(wait); wait = setTimeout(() => fill(find.value), 250); };
  const choose = cb => { onPick = cb; find.value = ''; fill(''); picker.showModal(); };

  /* Photos from a phone are made smaller before they are sent. That is quicker, and too much for no server. */
  const lighter = async f => {
    if (!/^image\/(jpeg|png|webp)$/.test(f.type) || f.size < 1200000) return f;
    try {
      const i = await createImageBitmap(f, { imageOrientation: 'from-image' }), k = Math.min(1, 1920 / Math.max(i.width, i.height));
      if (k === 1 && f.size < 4000000) return f;
      const c = document.createElement('canvas');
      c.width = Math.round(i.width * k); c.height = Math.round(i.height * k);
      c.getContext('2d').drawImage(i, 0, 0, c.width, c.height);
      const b = await new Promise(ok => c.toBlob(ok, f.type, .86));
      return b && b.size < f.size ? new File([b], f.name, { type: b.type }) : f;
    } catch { return f; }
  };
  const working = new Map(); // form => how many boxes are still busy
  document.addEventListener('change', async ev => {
    const i = ev.target;
    if (i.type !== 'file' || !i.name || i.ready || ![...i.files].some(f => f.type.startsWith('image/') && f.size >= 1200000)) { i.ready = false; return; }
    ev.stopImmediatePropagation();
    working.set(i.form, (working.get(i.form) || 0) + 1);
    const list = new DataTransfer();
    for (const f of [...i.files]) list.items.add(await lighter(f));
    i.files = list.files;
    i.ready = true;
    working.set(i.form, working.get(i.form) - 1);
    i.dispatchEvent(new Event('change', { bubbles: true }));
    if (!working.get(i.form) && i.form?.waits) { const b = i.form.waits.button; i.form.waits = null; i.form.requestSubmit(b); }
  }, true);
  document.addEventListener('submit', ev => { // Save was pressed while a photo was still being made smaller
    if (!working.get(ev.target)) return;
    ev.preventDefault(); ev.stopImmediatePropagation();
    ev.target.waits = { button: ev.submitter };
  }, true);

  /* Picture fields with live preview */
  $$('[data-imgf]').forEach(f => {
    const pv = $('.pv', f), hidden = $('input[type=hidden]', f), file = $('input[type=file]', f), png = $('[data-png]', f);
    const say = () => hidden.dispatchEvent(new Event('input', { bubbles: true })); // tells the page editor
    const show = src => { const i = new Image(); i.alt = 'Preview'; i.src = src; pv.replaceChildren(i); return i; };
    file.addEventListener('change', () => {
      const up = file.files[0];
      if (!up) return;
      if (up.size > 5 * 1024 * 1024) { file.value = ''; pv.textContent = 'That picture is over 5 MB. Please choose a smaller one.'; return; }
      if (f.closest('[data-live]')) { // the page editor stores the picture first, so that the preview can show it
        pv.textContent = 'Uploading…';
        const d = new FormData();
        d.append('image', up); d.append('csrf', csrf);
        fetch(api, { method: 'POST', body: d }).then(x => x.json()).catch(() => ({ error: 'The upload failed. Please try again.' })).then(r => {
          file.value = '';
          if (r.error) { pv.textContent = r.error; return; }
          hidden.value = r.path; show(r.url); say();
        });
        return;
      }
      const i = show(URL.createObjectURL(up));
      if (png && up.type === 'image/svg+xml') i.onload = () => { // send a PNG copy for icons and sharing pictures
        const w = i.naturalWidth || 512, h = i.naturalHeight || 512, k = 1024 / Math.max(w, h), c = document.createElement('canvas');
        c.width = Math.round(w * k); c.height = Math.round(h * k);
        c.getContext('2d').drawImage(i, 0, 0, c.width, c.height);
        png.value = c.toDataURL('image/png');
      };
    });
    $('[data-pick]', f).onclick = () => choose(m => { hidden.value = m.path; file.value = ''; show(m.thumb); say(); });
    const clear = $('[data-clear]', f);
    if (clear) clear.onclick = () => { hidden.value = ''; file.value = ''; pv.textContent = 'No picture'; say(); };
  });

  /* Logo size sliders resize the preview */
  $$('[data-range]').forEach(r => r.addEventListener('input', () => {
    r.nextElementSibling.textContent = r.value + ' px';
    const i = $(`input[type=hidden][name="${r.dataset.range}"]`).closest('[data-imgf]').querySelector('.pv img');
    if (i) i.style.height = r.value + 'px';
  }));

  /* Appointments: the edited message goes into the WhatsApp, SMS and email buttons */
  const letter = $('[data-letter]');
  if (letter) {
    const text = $('textarea', letter);
    const sync = () => $$('a[data-to]', letter).forEach(a => { a.href = a.dataset.to + encodeURIComponent(text.value); });
    text.addEventListener('input', sync);
    sync();
    $('[data-copytext]', letter).addEventListener('click', async ev => {
      try { await navigator.clipboard.writeText(text.value); } catch { text.select(); document.execCommand('copy'); }
      const s = ev.currentTarget; s.textContent = 'Copied'; setTimeout(() => { s.textContent = 'Copy the message'; }, 1800);
    });
  }

  /* Text and labels: search, and send only what changed */
  const labels = $('[data-labels]');
  if (labels) {
    const changed = {}, rows = $$('[data-k]', labels), box = $('[data-find]');
    box.oninput = () => { const q = box.value.toLowerCase(); rows.forEach(r => { r.hidden = !$$('input,textarea', r).some(i => i.value.toLowerCase().includes(q)); }); };
    rows.forEach(r => r.addEventListener('input', () => { changed[r.dataset.k] = Object.fromEntries($$('[data-l]', r).map(i => [i.dataset.l, i.value])); }));
    labels.addEventListener('submit', () => { labels.elements.changes.value = JSON.stringify(changed); });
  }

  /* Text editor. The plain text box stays in use if the editor cannot load. */
  if (window.Quill) $$('.editor').forEach(box => {
    const src = document.getElementById(box.dataset.for), label = $('label', box.parentNode);
    const addImage = () => {
      const i = document.createElement('input');
      i.type = 'file'; i.accept = 'image/jpeg,image/png,image/webp';
      i.onchange = async () => {
        const d = new FormData();
        d.append('image', await lighter(i.files[0])); d.append('csrf', csrf);
        const r = await fetch(api, { method: 'POST', body: d }).then(x => x.json()).catch(() => ({ error: 'The upload failed. Please try again.' }));
        if (r.error) { const p = document.createElement('p'); p.className = 'notice bad'; p.textContent = r.error; box.after(p); setTimeout(() => p.remove(), 8000); return; }
        const at = ed.getSelection(true).index;
        ed.insertEmbed(at, 'image', r.url, 'user'); ed.setSelection(at + 1);
      };
      i.click();
    };
    box.hidden = false;
    const ed = new Quill(box, {
      theme: 'snow',
      formats: ['header', 'bold', 'italic', 'underline', 'link', 'list', 'blockquote', 'image'],
      modules: { toolbar: { container: [[{ header: [2, 3, false] }], ['bold', 'italic', 'underline'], [{ list: 'bullet' }, { list: 'ordered' }], ['blockquote', 'link', 'image'], ['clean']], handlers: { image: addImage } } },
    });
    ed.setContents(ed.clipboard.convert({ html: src.value }), 'silent');
    ed.root.setAttribute('aria-label', label.textContent);
    if (src.lang) ed.root.lang = src.lang;
    label.onclick = () => ed.focus();
    src.hidden = true;
    ed.on('text-change', (a, b, by) => {
      if (by !== 'user') return;
      src.value = ed.getText().trim() || $('img', ed.root) ? ed.getSemanticHTML().replace(/&nbsp;/g, ' ') : '';
      src.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });
})();
