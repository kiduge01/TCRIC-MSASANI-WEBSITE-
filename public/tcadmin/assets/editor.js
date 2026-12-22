/* Page editor: sends what is typed to preview.php and shows the answer in the frame. Nothing reaches the website before Save. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const pe = $('.pe'), form = $('.boxes', pe), stage = $('.stage', pe), frame = $('iframe', pe), msg = $('.pmsg', pe);
  const save = $('[data-savenow]', pe), undo = $('[data-undo]', pe), state = $('[data-state]', pe);
  const { csrf, base } = document.body.dataset, page = pe.dataset.pe, kept = `editor:${base}:${page}`;
  const boxes = $$('input,textarea,select', form).filter(i => i.name && i.type !== 'file');
  const value = i => (i.type === 'checkbox' ? (i.checked ? '1' : '') : i.value);
  const was = new Map(boxes.map(i => [i.name, value(i)]));
  const byName = new Map(boxes.map(i => [i.name, i]));
  const changes = () => Object.fromEntries(boxes.filter(i => value(i) !== was.get(i.name)).map(i => [i.name, value(i)]));
  const count = () => Object.keys(changes()).length;
  const small = matchMedia('(max-width: 900px)');
  let last = null; // the box that was used last

  const tell = (text, ms = 5000) => { msg.textContent = text; msg.hidden = false; clearTimeout(tell.t); if (ms) tell.t = setTimeout(() => { msg.hidden = true; }, ms); };
  const status = text => {
    const n = count();
    save.disabled = !n;
    undo.hidden = !n;
    state.textContent = text || (n ? 'Not saved yet' : 'No changes yet');
  };
  /* A copy stays in this browser, because phones close pages that wait in the background */
  const keep = () => { try { count() ? (localStorage[kept] = JSON.stringify(changes())) : localStorage.removeItem(kept); } catch { /* storage is off */ } };

  /* ---- the frame ---- */
  const parse = html => new DOMParser().parseFromString(html, 'text/html');
  let shown = null, turn = 0, wait = 0;
  const post = (url, more) => {
    const d = new FormData();
    d.append('csrf', csrf); d.append('p', page); d.append('lang', pe.dataset.lang); d.append('changes', JSON.stringify(changes()));
    return fetch(url, { method: 'POST', body: d, ...more });
  };
  /* Change only what is different, so the page keeps its place and does not blink */
  const patch = (a, b, live, doc) => {
    if (a.isEqualNode(b)) return;
    if (!live || live.nodeName !== a.nodeName || a.nodeName !== b.nodeName) { live?.replaceWith(doc.importNode(b, true)); return; }
    if (a.nodeType !== 1) { live.data = b.data; return; }
    if (a.classList.contains('cd-nums')) return;
    for (const n of new Set([...a.getAttributeNames(), ...b.getAttributeNames()])) {
      const x = a.getAttribute(n), y = b.getAttribute(n);
      if (x === y) continue;
      if (n === 'class') { live.classList.remove(...a.classList); live.classList.add(...b.classList); continue; }
      const to = n.startsWith('data-src') && !live.hasAttribute(n) ? n.slice(5) : n; // pictures that were loaded in the meantime
      y === null ? live.removeAttribute(to) : live.setAttribute(to, y);
    }
    const A = [...a.childNodes], B = [...b.childNodes], L = [...live.childNodes];
    if (L.length < A.length) { live.replaceChildren(...B.map(x => doc.importNode(x, true))); return; }
    if (A.length === B.length) { A.forEach((x, i) => patch(x, B[i], L[i], doc)); return; }
    let s = 0, e = 0;
    while (s < A.length && s < B.length && A[s].isEqualNode(B[s])) s++;
    while (e < A.length - s && e < B.length - s && A[A.length - 1 - e].isEqualNode(B[B.length - 1 - e])) e++;
    const before = L[A.length - e] || null;
    L.slice(s, A.length - e).forEach(x => x.remove());
    B.slice(s, B.length - e).forEach(x => live.insertBefore(doc.importNode(x, true), before));
  };
  const draw = async whole => {
    const mine = ++turn;
    let html;
    try {
      const r = await post(pe.dataset.preview);
      html = await r.text();
      if (!r.ok || r.redirected) throw new Error();
    } catch {
      if (mine === turn) tell('The preview could not be loaded. Check your internet. If you were signed out, sign in again: what you typed is kept in this browser.', 0);
      return;
    }
    if (mine !== turn) return; // something newer is on its way
    if (msg.textContent.startsWith('The preview could')) msg.hidden = true;
    const next = parse(html), doc = frame.contentDocument;
    if (whole || !shown) {
      frame.onload = ready;
      frame.srcdoc = html;
    } else {
      patch(shown.body, next.body, doc.body, doc);
      $$('.reveal-text', doc).forEach(x => x.classList.add('in'));
      find(last);
    }
    shown = next;
  };
  const later = () => { clearTimeout(wait); wait = setTimeout(draw, 350); };

  /* ---- from a box to its place on the page, and back ---- */
  const norm = s => s.replace(/\s+/g, ' ').trim();
  const lines = i => { // the words of a box as they appear on the page
    const v = value(i);
    if (i.classList.contains('richsrc')) return $$('p,h2,h3,h4,li,blockquote', parse(v)).map(x => norm(x.textContent)).filter(Boolean);
    return i.type === 'checkbox' ? [] : v.split('\n').map(norm).filter(Boolean);
  };
  const ours = i => !i.name.match(/_(en|sw)$/) || i.name.endsWith('_' + pe.dataset.lang);
  const inEdge = el => !!el.closest('.site-head,.foot');
  const spot = i => {
    const doc = frame.contentDocument, edge = page === 'common';
    if (i.name.match(/image|photo/) && i.value) return $$('img', doc).find(x => x.src.includes(i.value.split('?')[0]) || x.dataset.src?.includes(i.value.split('?')[0]));
    const text = lines(i)[0];
    if (!text) return null;
    const hits = $$('main *, .site-head *, .foot *', doc).filter(el => norm(el.textContent) === text && !$$('*', el).some(c => norm(c.textContent) === text));
    return hits.find(el => inEdge(el) === edge && (el.offsetParent || el.closest('.hslide'))) || hits[0];
  };
  const find = i => {
    const win = frame.contentWindow, el = i && ours(i) && spot(i);
    if (!el || !win) return;
    const slide = el.closest('.hslide,.hbg');
    if (slide) $(`[data-go="${[...slide.parentNode.children].indexOf(slide)}"]`, frame.contentDocument)?.click();
    const r = el.getBoundingClientRect();
    if (r.top < 90 || r.bottom > win.innerHeight - 20) win.scrollTo({ top: win.scrollY + r.top - win.innerHeight / 3, behavior: 'smooth' });
    el.style.outline = '3px solid #ff5a6a'; el.style.outlineOffset = '4px';
    clearTimeout(el.fade); el.fade = setTimeout(() => { el.style.outline = ''; }, 1400);
  };
  const boxOf = el => {
    const mine = boxes.filter(ours), img = el.closest('img') || $('img', el.closest('.arch,.big,.taglogo,.portrait') || document.createElement('i'));
    if (img) { const hit = mine.find(i => i.name.match(/image|photo/) && i.value && img.src.includes(i.value.split('?')[0])); if (hit) return hit; }
    for (let x = el, n = 0; x && x.nodeName !== 'MAIN' && x.nodeName !== 'BODY' && n < 5; x = x.parentElement, n++) {
      const text = norm(x.textContent);
      const hit = text && (mine.find(i => !i.classList.contains('richsrc') && lines(i).includes(text)) || mine.find(i => i.classList.contains('richsrc') && lines(i).includes(text)));
      if (hit) return hit;
    }
    return null;
  };
  const open = i => {
    last = i;
    view('edit');
    i.closest('details').open = true;
    const rich = i.classList.contains('richsrc') && window.Quill?.find($(`.editor[data-for="${i.id}"]`)), at = i.closest('.f');
    if (rich) rich.focus(); else if (i.type !== 'hidden') i.focus({ preventScroll: true });
    at.scrollIntoView({ block: 'center', behavior: 'smooth' });
    at.classList.add('hit'); setTimeout(() => at.classList.remove('hit'), 1400);
  };
  const ready = () => {
    const doc = frame.contentDocument;
    const css = doc.createElement('style');
    css.textContent = 'html{scrollbar-width:none}.loader{display:none!important}main :is(h1,h2,h3,p,b,img,li,.btn):hover{outline:2px dashed #ff5a6a;outline-offset:3px;cursor:pointer}';
    doc.head.append(css);
    doc.addEventListener('submit', ev => ev.preventDefault(), true);
    doc.addEventListener('click', ev => {
      const el = ev.target;
      if (!ev.isTrusted || el.closest('.burger,.has>button,[data-prev],[data-next],.dot,summary')) return;
      ev.preventDefault(); ev.stopPropagation();
      const tongue = el.closest('.langs a');
      if (tongue) { speak(tongue.lang); return; }
      const box = boxOf(el);
      if (box) open(box);
      else if (norm(el.textContent) || el.nodeName === 'IMG') tell(inEdge(el) && page !== 'common' ? 'The menu and the bottom of the page are under "Menu and bottom of every page" in the list of pages.' : 'This part comes from a list. Look under "Also on this page", below the boxes.');
    }, true);
    if (page === 'common' && last === null) frame.contentWindow.scrollTo(0, 0);
    find(last);
  };

  /* ---- sizes ---- */
  const SIZE = { phone: [390, 844], tablet: [820, 1180], desktop: [1366, 0] };
  const fit = () => {
    const [w, h] = SIZE[pe.dataset.size], W = stage.clientWidth - 20, H = stage.clientHeight - 20;
    if (W < 50) return;
    const k = Math.min(1, W / w), full = H / k, high = h ? Math.min(h, full) : Math.min(1000, full);
    frame.style.cssText = `width:${w}px;height:${high}px;transform:scale(${k});margin-left:${(W + 20 - w * k) / 2}px`;
  };
  new ResizeObserver(fit).observe(stage);
  const room = () => { // on phones the preview fills what the bars leave free
    pe.style.setProperty('--head', $('.head').offsetHeight + 'px');
    pe.style.setProperty('--from', $('.head').offsetHeight + $('.pbar', pe).offsetHeight + 'px');
  };
  addEventListener('resize', room);
  const press = (all, on) => all.forEach(b => b.setAttribute('aria-pressed', b === on));
  const size = s => { pe.dataset.size = s; press($$('[data-s]', pe), $(`[data-s=${s}]`, pe)); fit(); };
  const speak = l => { pe.dataset.lang = l; press($$('[data-l]', pe), $(`[data-l=${l}]`, pe)); if (last) last = byName.get(last.name.replace(/_(en|sw)$/, '_' + l)) || last; draw(true); };
  const view = v => { pe.dataset.view = v; press($$('[data-v]', pe), $(`[data-v=${v}]`, pe)); if (v === 'look') { document.activeElement?.blur(); room(); setTimeout(() => find(last), 60); } };
  $$('[data-s]', pe).forEach(b => b.addEventListener('click', () => { size(b.dataset.s); setTimeout(() => find(last), 80); }));
  $$('[data-l]', pe).forEach(b => b.addEventListener('click', () => speak(b.dataset.l)));
  $$('[data-v]', pe).forEach(b => b.addEventListener('click', () => view(b.dataset.v)));

  /* ---- typing, saving ---- */
  const boxFor = el => byName.get(el.name) || byName.get(document.getElementById(el.closest?.('.editor')?.dataset.for)?.name);
  form.addEventListener('focusin', ev => { const i = boxFor(ev.target); if (i && i !== last) { last = i; if (!small.matches) find(i); } });
  const touched = ev => { const i = boxFor(ev.target); if (!i) return; last = i; status(); keep(); later(); };
  form.addEventListener('input', touched);
  form.addEventListener('submit', ev => ev.preventDefault());
  save.addEventListener('click', async () => {
    const sent = changes();
    save.disabled = true;
    state.textContent = 'Saving…';
    let r;
    try {
      const x = await post(pe.dataset.save);
      r = (x.headers.get('content-type') || '').includes('json') ? await x.json() : { error: 'You were signed out, or the page was open for too long. What you typed is kept in this browser: reload the page and save again.' };
    } catch { r = { error: 'Not saved. Check your internet and try again.' }; }
    if (r.error) { status('Not saved'); tell(r.error, 0); if (small.matches) { state.textContent = r.error; } return; }
    for (const k in sent) was.set(k, sent[k]);
    keep();
    msg.hidden = true;
    status(count() ? '' : 'Saved. Visitors see it now.');
  });
  const leave = ev => { if (count()) ev.preventDefault(); };
  addEventListener('beforeunload', leave);
  undo.closest('form').addEventListener('submit', ev => {
    if (!ev.currentTarget.dataset.ok) return; // admin.js asks first
    ev.preventDefault();
    removeEventListener('beforeunload', leave);
    try { localStorage.removeItem(kept); } catch { /* storage is off */ }
    location.reload();
  });
  $('[data-page]', pe).addEventListener('change', ev => { removeEventListener('beforeunload', leave); location.href = ev.target.value; }); // unsaved words wait in this browser

  /* Bring back what was typed but not saved */
  try {
    const old = JSON.parse(localStorage[kept] || '{}');
    let n = 0;
    for (const k in old) {
      const i = byName.get(k);
      if (!i) continue;
      n++;
      if (i.type === 'checkbox') i.checked = old[k] === '1'; else i.value = old[k];
      const rich = i.classList.contains('richsrc') && window.Quill?.find($(`.editor[data-for="${i.id}"]`));
      if (rich) rich.setContents(rich.clipboard.convert({ html: old[k] }), 'silent');
      const pv = i.type === 'hidden' && $('.pv', i.closest('[data-imgf]') || form);
      if (pv) { const p = new Image(); p.alt = 'Preview'; p.src = /^https?:/.test(old[k]) ? old[k] : base + old[k]; old[k] ? pv.replaceChildren(p) : (pv.textContent = 'No picture'); }
    }
    status(n && count() ? 'Not saved yet. These are your changes from last time.' : '');
  } catch { status(); }
  if (small.matches) size('phone');
  fit();
  draw(true);
})();
