/* Page editor. Words are typed on the page itself or in the boxes; preview.php draws the page with them. Nothing reaches the website before Save. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const pe = $('.pe'), form = $('.boxes', pe), stage = $('.stage', pe), frame = $('iframe', pe), msg = $('.pmsg', pe);
  const panel = $('.sel', pe), info = JSON.parse(pe.dataset.info);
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
  let sel = null; // what is selected on the page
  let typing = null; // the text being typed on the page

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
  /* preview.php puts invisible signs around every text that can be changed: which box, which line, and the end.
     Turn them into data-ed="number of the box" data-line="line", and take the signs out of everything else. */
  const SIGN = /[\uE080-\uF8FF]/g, CODED = /%E[EF]%[89AB][0-9A-F]%[89AB][0-9A-F]/gi;
  const signs = doc => {
    for (const el of $$('*', doc)) for (const a of [...el.attributes]) {
      const box = a.name === 'placeholder' && a.value.match(/[\uE100-\uF8FF]/);
      const clean = a.value.replace(SIGN, '').replace(CODED, '');
      if (box) el.dataset.box = box[0].charCodeAt(0) - 0xE100;
      if (clean !== a.value) el.setAttribute(a.name, clean);
    }
    const walk = doc.createTreeWalker(doc.documentElement, NodeFilter.SHOW_TEXT), texts = [];
    while (walk.nextNode()) if (walk.currentNode.data.search(SIGN) > -1) texts.push(walk.currentNode);
    let from = null; // a text that began in an earlier piece of the page
    const give = (el, id, line) => { el.dataset.ed = id; el.dataset.line = line; };
    for (const n of texts) {
      if (n.parentNode.closest('script,style,title,option')) { n.data = n.data.replace(SIGN, ''); continue; }
      const out = [];
      for (const m of n.data.matchAll(/([\uE100-\uF8FF])([\uE080-\uE0FE])|(\uE0FF)|([^\uE080-\uF8FF]+)/g)) {
        if (m[1]) { from = { id: m[1].charCodeAt(0) - 0xE100, line: m[2].charCodeAt(0) - 0xE080, n }; out.push(from); }
        else if (m[3]) {
          if (from && from.n !== n) { // it runs over several elements: the element around all of them
            let all = from.n.parentNode;
            while (!all.contains(n)) all = all.parentNode;
            give(all, from.id, from.line);
          }
          from = null;
        } else out.push({ text: m[4], of: from?.n === n ? from : null });
      }
      if (from?.n === n) out.forEach(x => { if (x.of === from) x.of = null; }); // no end yet
      const pieces = out.filter(x => x.text);
      if (!pieces.length) { n.data = ''; continue; }
      if (pieces.length === 1 && n.parentNode.childNodes.length === 1 && pieces[0].of) { n.data = pieces[0].text; give(n.parentNode, pieces[0].of.id, pieces[0].of.line); continue; }
      const last = n.nextSibling, home = n.parentNode;
      let first = true;
      for (const x of pieces) {
        let add = first ? n : doc.createTextNode('');
        add.data = x.text;
        if (x.of) { const w = doc.createElement('tx-t'); give(w, x.of.id, x.of.line); if (first) n.replaceWith(w); w.append(add); add = w; }
        if (!first) home.insertBefore(add, last);
        first = false;
      }
    }
    return doc;
  };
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
    if (mine !== turn || typing) return; // something newer is on its way
    if (msg.textContent.startsWith('The preview could')) msg.hidden = true;
    const next = signs(parse(html)), doc = frame.contentDocument;
    if (whole || !shown) {
      frame.onload = ready;
      frame.srcdoc = '<!DOCTYPE html>' + next.documentElement.outerHTML;
    } else {
      patch(shown.body, next.body, doc.body, doc);
      $$('.reveal-text', doc).forEach(x => x.classList.add('in'));
      again();
      if (!typing) find(last);
    }
    shown = next;
    lists();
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
    const id = info.marks.indexOf(i.name.replace(/_(en|sw)$/, '')), signed = $$(`[data-ed="${id}"]`, doc);
    if (signed.length) return signed.find(el => inEdge(el) === edge && (el.offsetParent || el.closest('.hslide'))) || signed[0];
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
  /* ---- what was tapped ---- */
  const PIC = /image|photo/;
  const pictures = root => $$('img', root).concat(root.nodeName === 'IMG' ? [root] : []).map(img => {
    const src = img.getAttribute('src') + ' ' + (img.dataset.src || '');
    return { el: img, i: boxes.find(i => PIC.test(i.name) && i.value && src.includes(i.value.split('?')[0].replace(/\.\w+$/, ''))) };
  }).filter((x, n, all) => x.i && all.findIndex(y => y.i === x.i) === n);
  const boxOfText = el => {
    const name = info.marks[el.dataset.ed];
    return name && (byName.get(`${name}_${pe.dataset.lang}`) || byName.get(name));
  };
  const other = i => byName.get(i.name.replace(/_(en|sw)$/, m => (m === '_en' ? '_sw' : '_en')));
  const isRich = i => i.classList.contains('richsrc');
  const pieces = el => $$(`[data-ed="${el.dataset.ed}"][data-line="${el.dataset.line}"]`, frame.contentDocument);
  const kindOf = el => {
    if (el.closest('button,.btn')) return 'Button';
    return { H: 'Heading', L: 'Line' }[el.closest('h1,h2,h3,li,p,b')?.nodeName[0]] || 'Text';
  };
  const partsOf = el => { const all = []; for (let x = el.closest('[data-part]'); x; x = x.parentElement.closest('[data-part]')) if (info.parts[x.dataset.part]) all.push(x); return all; };

  /* ---- hiding, deleting and bringing back ---- */
  const gone = byName.get('x-parts');
  const off = () => { const x = JSON.parse(gone.value || '{}'); return Array.isArray(x) ? {} : x; };
  const switchOf = name => byName.get('s-home_show_' + name);
  const nameOf = key => info.parts[key]?.label || (() => {
    const i = byName.get(`${key}_${pe.dataset.lang}`);
    const words = i ? norm(isRich(i) ? parse(i.value).body.textContent : i.value) : key;
    return `“${words.length > 40 ? words.slice(0, 40) + '…' : words}”`;
  })();
  const set = (key, how) => { // how: hidden, deleted or '' to bring it back
    const all = off(), sw = switchOf(key);
    how ? (all[key] = how) : delete all[key];
    if (sw) { sw.checked = !how; if (how === 'hidden') delete all[key]; }
    gone.value = JSON.stringify(all);
    if (JSON.stringify(Object.entries(all).sort()) === JSON.stringify(Object.entries(JSON.parse(was.get('x-parts') || '{}')).sort())) gone.value = was.get('x-parts');
    status(); keep(); lists(); draw();
  };
  const remove = (key, how) => {
    const go = () => {
      const name = nameOf(key);
      finish(); set(key, how); sel = { note: `${name} is ${how} on this page. ${count() ? 'Visitors see it until you save.' : ''}`, key };
      paint();
    };
    if (how === 'hidden') { go(); return; }
    const ask = $('#ask');
    $('p', ask).textContent = `Delete ${nameOf(key)} from this page? You can still bring it back later, under “Hidden and deleted parts”.`;
    $('button[value=yes]', ask).textContent = 'Delete';
    ask.returnValue = 'no';
    ask.onclose = () => { if (ask.returnValue === 'yes') go(); };
    ask.showModal();
  };
  const make = (tag, text, cls, act) => { const x = document.createElement(tag); if (text) x.textContent = text; if (cls) x.className = cls; if (act) { x.type = 'button'; x.addEventListener('click', act); } return x; };
  const lists = () => { // the two cards above the boxes
    const all = off(), keys = new Set(Object.keys(all).filter(k => !switchOf(k)));
    for (const k in info.parts) { const sw = switchOf(k); if (sw && !sw.checked) keys.add(k); }
    const card = $('[data-gone]', pe), ul = $('ul', card);
    card.hidden = !keys.size;
    ul.replaceChildren(...[...keys].map(k => {
      const li = make('li'), words = make('span', nameOf(k));
      words.append(make('small', all[k] === 'deleted' ? 'Deleted' : 'Hidden'));
      li.append(words, make('button', 'Bring back', 'b ghost sm', () => { set(k, ''); tell(`${nameOf(k)} is back. Save to show it to visitors.`); }));
      return li;
    }));
    const pics = shown ? boxes.filter(i => PIC.test(i.name) && i.type === 'hidden') : [], place = $('[data-pics]', pe);
    place.hidden = !pics.length;
    $('.pics', place).replaceChildren(...pics.map(i => thumb(i)));
  };
  const thumb = i => {
    const b = make('button', '', 'pic', () => { finish(); const el = spot(i); sel = { pic: i, el: el || null }; last = i; if (small.matches) view('look'); find(i); paint(); });
    const pv = $('.pv img', i.closest('[data-imgf]'));
    if (pv) { const p = new Image(); p.src = pv.src; p.alt = ''; b.append(p); } else b.append(make('span', 'No picture'));
    const at = i.closest('details');
    b.setAttribute('aria-label', 'Change the picture: ' + norm($('summary', at)?.textContent || ''));
    return b;
  };

  /* ---- typing on the page ---- */
  const plain = el => { // the words of an element, with a line break for each <br>
    let o = '';
    const go = n => n.childNodes.forEach(c => { if (c.nodeType === 3) o += c.data; else if (c.nodeName === 'BR') o += '\n'; else { if (/^(DIV|P)$/.test(c.nodeName) && o && !o.endsWith('\n')) o += '\n'; go(c); } });
    go(el);
    return o.replace(/\u00a0/g, ' ').replace(/\n$/, '');
  };
  const put = (i, v) => { // write into a box, and into its formatted twin
    i.value = v;
    const q = isRich(i) && window.Quill?.find($(`.editor[data-for="${i.id}"]`));
    if (q) q.setContents(q.clipboard.convert({ html: v }), 'silent');
    status(); keep();
  };
  const several = (i, el) => i.nodeName === 'TEXTAREA' && (value(i).includes('\n') || i.rows > 5 || !!el.closest('.quote,.otimes,.steps')); // Enter starts a new line here
  const start = (el, x, y) => {
    if (typing?.el === el) return;
    finish();
    const i = boxOfText(el), doc = frame.contentDocument, rich = isRich(i);
    const full = value(i) || (other(i) ? value(other(i)) : ''), line = +el.dataset.line;
    typing = { el, i, rich, line, full, html: el.innerHTML, before: value(i), changed: false, many: !rich && several(i, el), id: pieces(el).indexOf(el) };
    if (rich) { if ($('details', el)) el.innerHTML = full; }
    else if (full && norm(el.textContent) !== norm(full.split('\n')[line] ?? '')) el.textContent = full.split('\n')[line] ?? '';
    try { el.contentEditable = rich ? 'true' : 'plaintext-only'; } catch { el.contentEditable = 'true'; }
    el.setAttribute('enterkeyhint', rich || typing.many ? 'enter' : 'done');
    el.classList.add('ed-type');
    pe.classList.add('typing');
    el.focus({ preventScroll: true });
    const pos = x === undefined ? null : doc.caretPositionFromPoint?.(x, y), old = pos || x === undefined ? null : doc.caretRangeFromPoint?.(x, y);
    const at = pos ? [pos.offsetNode, pos.offset] : old ? [old.startContainer, old.startOffset] : null, pick = doc.getSelection();
    if (at && el.contains(at[0])) pick.collapse(...at); else { pick.selectAllChildren(el); pick.collapseToEnd(); }
    if (rich) doc.execCommand('defaultParagraphSeparator', false, 'p');
  };
  const typed = () => {
    if (!typing) return;
    const { el, i, rich, line, full } = typing;
    typing.changed = true;
    let v;
    if (rich) v = norm(el.textContent) || $('img', el) ? el.innerHTML.replace(/&nbsp;/g, ' ') : '';
    else {
      const all = full.split('\n');
      all[line] = plain(el);
      v = all.join('\n');
      if (!typing.many) v = v.replace(/\s*\n\s*/g, m => (full.includes('\n') ? m : ' '));
      if (i.maxLength > 0 && v.length > i.maxLength) { v = v.slice(0, i.maxLength); tell(`This text can have ${i.maxLength} letters. The rest will be left out.`); }
    }
    i.value = v;
    status(); keep();
  };
  const finish = () => {
    const t = typing;
    if (!t) return;
    typing = null;
    pe.classList.remove('typing');
    const { el, i } = t;
    el.contentEditable = 'inherit'; el.removeAttribute('contenteditable'); el.removeAttribute('enterkeyhint'); el.classList.remove('ed-type');
    if (el.isConnected) el.blur();
    if (!t.changed || value(i) === t.before) { el.innerHTML = t.html; return; }
    // the copy that the next answer is compared with must hold the same words
    const twin = $$(`[data-ed="${el.dataset.ed}"][data-line="${el.dataset.line}"]`, shown)[t.id];
    if (twin) twin.innerHTML = el.innerHTML;
    put(i, value(i));
    if (value(i).trim() === '' && i.name.startsWith('t-')) tell('Without words, the original words come back. To take this text off the page, use Hide or Delete.', 7000);
    draw();
  };

  /* ---- the panel for what was tapped ---- */
  const again = () => { // after the page was drawn again: find the selected thing in it
    if (!sel?.el) return;
    if (!sel.el.isConnected) {
      const doc = frame.contentDocument;
      sel.el = sel.pic ? spot(sel.pic) : sel.id ? $$(`[data-ed="${sel.id[0]}"][data-line="${sel.id[1]}"]`, doc)[sel.id[2]] : $(`[data-part="${sel.part}"]`, doc);
      if (!sel.el) sel = null;
    }
    paint();
  };
  const outline = el => { $$('.ed-on', frame.contentDocument).forEach(x => x.classList.remove('ed-on')); el?.classList.add('ed-on'); };
  const close = () => { finish(); sel = null; paint(); };
  const paint = () => {
    panel.hidden = !sel;
    pe.classList.toggle('picked', !!sel);
    if (!sel) { outline(null); panel.replaceChildren(); return; }
    const head = make('div', '', 'selhead'), more = make('div', '', 'selmore'), row = (...x) => { const p = make('p', '', 'row'); p.append(...x); return p; };
    const done = make('button', 'Done', 'b sm', close);
    if (sel.note) {
      head.append(make('b', sel.note), row(make('button', 'Bring it back', 'b ghost sm', () => { set(sel.key, ''); close(); }), make('button', 'OK', 'b sm', close)));
      outline(null);
      panel.replaceChildren(head);
      return;
    }
    const i = sel.text || sel.pic, items = [];
    const chain = sel.el ? partsOf(sel.el) : [];
    if (sel.text) items.push({ label: kindOf(sel.el), el: sel.el, key: /^[tp]-/.test(sel.text.name) && !sel.el.closest('form,label,.banner,.site-head,.foot,.loader') ? sel.text.name.replace(/_(en|sw)$/, '') : null });
    if (sel.pic) items.push({ label: 'Picture', el: sel.el });
    chain.forEach(x => items.push({ label: info.parts[x.dataset.part].label, el: x, key: info.parts[x.dataset.part].off ? x.dataset.part : null, part: true }));
    if (!sel.at || !items.some(x => x.el === sel.at)) sel.at = (sel.part ? items.find(x => x.el === sel.el) : items[0])?.el;
    const on = items.find(x => x.el === sel.at) || items[0];

    if (sel.text) {
      const rich = isRich(i), base = i.name.replace(/_(en|sw)$/, ''), also = info.shared[base] || (/^s-(phone|address|footer_text|pastor_name|pastor_title)$/.test(base) ? ['the other pages'] : null);
      head.append(make('b', rich ? 'Text: type on the page' : `${kindOf(sel.el)}: type on the page`));
      const tools = row();
      if (rich) {
        const doc = frame.contentDocument, cmd = (name, arg) => { if (typing?.el !== sel.el) start(sel.el); doc.execCommand(name, false, arg); typed(); };
        const key = (text, label, act, cls) => { const b = make('button', text, 'b ghost sm key ' + (cls || ''), act); b.setAttribute('aria-label', label); return b; };
        const block = tag => { let n = doc.getSelection().anchorNode; n = n?.nodeType === 3 ? n.parentElement : n; cmd('formatBlock', n?.closest(tag) ? 'p' : tag); };
        tools.append(key('B', 'Bold', () => cmd('bold')), key('I', 'Italic', () => cmd('italic'), 'it'), key('Heading', 'Heading', () => block('h3')), key('List', 'List', () => cmd('insertUnorderedList')), key('Quote', 'Quotation', () => block('blockquote')));
      }
      const back = make('button', 'Undo changes to this text', 'b ghost sm', () => { finish(); put(i, was.get(i.name)); draw(); paint(); });
      back.dataset.back = '';
      tools.append(back, make('button', 'Hide or delete', 'b ghost sm onlytyping', () => { finish(); paint(); }), done);
      head.append(tools);
      const orig = norm(isRich(i) ? parse(was.get(i.name)).body.textContent : was.get(i.name)), p = make('p', '', 'orig');
      p.append(make('b', 'Original: '), orig ? (orig.length > 160 ? orig.slice(0, 160) + '…' : orig) : 'nothing written in this language yet');
      more.append(p);
      if (also) more.append(make('p', `These words are also on: ${also.length > 4 ? also.slice(0, 4).join(', ') + ' and other pages' : also.join(', ')}. They change there too.`, 'help'));
    } else if (sel.pic) {
      const f = i.closest('[data-imgf]');
      head.append(make('b', 'Picture'), row(make('button', 'Upload new', 'b sm', () => $('input[type=file]', f).click()), make('button', 'Choose from library', 'b ghost sm', () => $('[data-pick]', f).click()),
        make('button', 'Undo', 'b ghost sm', () => { i.value = was.get(i.name); showPic(i); status(); keep(); draw(); }), done));
    } else {
      head.append(make('b', on ? on.label : 'This part'), row(done));
      if (sel.list) more.append(make('p', 'These words come from a list with its own page in the admin.', 'help'));
    }
    if (items.length) {
      const chips = make('p', '', 'chips');
      items.forEach((x, n) => {
        if (n) chips.append(make('span', '›'));
        const c = make('button', x.label, '', () => { finish(); sel.at = x.el; paint(); x.el && look(x.el); });
        c.setAttribute('aria-pressed', x === on);
        chips.append(c);
      });
      more.append(make('p', 'Part of the page', 'cap'), chips);
      if (on?.key) more.append(row(make('button', 'Hide', 'b sm', () => remove(on.key, 'hidden')), make('button', 'Delete…', 'b ghost sm bad', () => remove(on.key, 'deleted'))));
      else if (on?.part) more.append(make('p', 'The page needs this part, so it cannot be hidden. You can take the whole page out of the menu under “Menu and bottom of every page”.', 'help'));
      else if (sel.text) more.append(make('p', 'This text cannot be hidden by itself, because the page needs it here.', 'help'));
      else if (sel.pic && items.length > 1) more.append(make('p', 'To hide a picture, choose the bigger part it belongs to.', 'help'));
    } else if (sel.el?.closest('.banner')) more.append(make('p', 'The title and the menu are always on the page.', 'help'));
    const links = [];
    const src = chain.map(x => info.parts[x.dataset.part].from).find(Boolean);
    if (sel.list || !i) for (const [name, url] of src ? [src] : sel.list ? info.from : []) { const a = make('a', 'Open ' + name, 'b ghost sm'); a.href = url; links.push(a); }
    if (i) links.push(make('button', 'Show its box', 'b link sm', () => { finish(); open(i); }));
    if (links.length) more.append(row(...links));
    const inside = !sel.text && !sel.pic && sel.el ? pictures(sel.el) : [];
    if (inside.length) { const g = make('div', '', 'pics'); g.append(...inside.map(x => thumb(x.i))); more.append(make('p', 'Pictures in this part', 'cap'), g); }
    panel.replaceChildren(head, more);
    outline(typing ? null : on?.el || sel.el);
  };
  const look = el => { const win = frame.contentWindow, r = el.getBoundingClientRect(); if (r.top < 70 || r.top > win.innerHeight * 0.7) win.scrollTo({ top: win.scrollY + r.top - 100, behavior: 'smooth' }); };
  const showPic = i => {
    const pv = $('.pv', i.closest('[data-imgf]')), v = i.value;
    if (v) { const p = new Image(); p.alt = 'Preview'; p.src = /^https?:/.test(v) ? v : base + v; pv.replaceChildren(p); } else pv.textContent = 'No picture';
  };
  const tap = ev => {
    const el = ev.target, text = el.closest('[data-ed]'), pic = pictures(el.nodeName === 'IMG' ? el : el.closest('.arch,.big,.taglogo,.portrait,.apic') || document.createElement('i'))[0];
    if (typing && text === typing.el) return;
    finish();
    const i = text && boxOfText(text);
    if (i) {
      if (text.closest('[data-countdown]')) { open(i); return; } // the clock writes there every second
      const partly = isRich(i) && pieces(text).length > 1;
      sel = { text: i, el: text, id: [text.dataset.ed, text.dataset.line, pieces(text).indexOf(text)] };
      last = i;
      if (partly) { open(i); return; } // one text shown in several places: its box has all of it
      start(text, ev.clientX, ev.clientY);
      paint();
      return;
    }
    const hint = el.closest('[data-box]') || el.closest('.field,.pillform')?.querySelector('[data-box]');
    if (hint) { open(boxOfText({ dataset: { ed: hint.dataset.box } })); return; }
    if (pic) { sel = { pic: pic.i, el: pic.el }; last = pic.i; paint(); return; }
    const part = partsOf(el)[0];
    if (part) { sel = { el: part, part: part.dataset.part, list: !!norm(el.textContent) && !el.matches('section,.wrap,.vbg,form,[data-part]') }; paint(); return; }
    close();
    if (inEdge(el) && page !== 'common') tell('The menu and the bottom of the page are under “Menu and bottom of every page” in the list of pages.');
    else if (norm(el.textContent)) tell('This part has its own page in the admin. Look under “Also on this page”, below the boxes.');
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
    css.textContent = 'html{scrollbar-width:none}.loader{display:none!important}[data-ed]:hover,img:hover{outline:2px dashed #ff5a6a;outline-offset:3px;cursor:text}img:hover{cursor:pointer;outline-offset:-4px}'
      + '.ed-on{outline:3px solid #ff5a6a!important;outline-offset:3px}:is(section,.vbg img).ed-on{outline-offset:-4px}.ed-type{outline:3px solid #ff5a6a!important;outline-offset:5px;border-radius:4px;cursor:text;caret-color:#ff5a6a;min-width:1ch;white-space:pre-wrap;user-select:text;-webkit-user-select:text}.prose.ed-type{white-space:normal}tx-t.ed-type:empty{display:inline-block}';
    doc.head.append(css);
    doc.addEventListener('submit', ev => ev.preventDefault(), true);
    doc.addEventListener('click', ev => {
      const el = ev.target;
      if (!ev.isTrusted || el.closest('.burger,[data-prev],[data-next],.dot,summary .ic') || el.closest('.has>button') && !el.closest('[data-ed]')) return;
      ev.preventDefault(); ev.stopPropagation();
      const tongue = el.closest('.langs a');
      if (tongue) { speak(tongue.lang); return; }
      tap(ev);
    }, true);
    doc.addEventListener('input', typed, true);
    doc.addEventListener('keydown', ev => {
      if (!typing) return;
      ev.stopPropagation();
      if (ev.isComposing) return;
      if (ev.key === 'Escape') { ev.preventDefault(); finish(); paint(); }
      else if (ev.key === 'Enter' && !typing.rich) { ev.preventDefault(); if (typing.many || ev.shiftKey && typing.i.nodeName === 'TEXTAREA') doc.execCommand('insertLineBreak'); else { finish(); paint(); } }
      else if (ev.key === ' ' && typing.el.closest('button,summary')) { ev.preventDefault(); doc.execCommand('insertText', false, ' '); }
    }, true);
    doc.addEventListener('keyup', ev => { if (typing && ev.key === ' ') ev.preventDefault(); }, true);
    doc.addEventListener('paste', ev => { // only the words come along, never the look of another website
      if (!typing) return;
      ev.preventDefault();
      const text = ev.clipboardData.getData('text/plain').replace(/\r/g, '');
      if (typing.rich && /\n/.test(text.trim())) { const p = document.createElement('p'); doc.execCommand('insertHTML', false, text.trim().split(/\n+/).map(x => { p.textContent = x; return p.outerHTML; }).join('')); }
      else doc.execCommand('insertText', false, typing.many || typing.rich ? text : text.replace(/\s*\n\s*/g, ' ').trim());
    }, true);
    doc.addEventListener('drop', ev => ev.preventDefault(), true);
    doc.addEventListener('focusout', () => setTimeout(() => { if (typing && doc.activeElement !== typing.el && !panel.contains(document.activeElement)) { finish(); paint(); } }), true);
    lists();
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
  /* Phones: the page keeps the room between the bars, the panel and the keyboard, and the words being typed stay in sight */
  const settle = () => {
    const vv = window.visualViewport, kb = vv ? Math.max(0, innerHeight - vv.height - vv.offsetTop) : 0;
    pe.style.setProperty('--kb', (kb > 80 && vv.scale < 1.05 ? kb : 0) + 'px');
    pe.style.setProperty('--sel', (panel.hidden ? 0 : panel.offsetHeight) + 'px');
    pe.style.setProperty('--save', $('.psave', pe).offsetHeight + 'px');
    if (!typing) return;
    setTimeout(() => {
      if (!typing) return;
      const win = frame.contentWindow, r = win.document.getSelection().rangeCount && win.document.getSelection().getRangeAt(0).getBoundingClientRect(), b = r?.height ? r : typing.el.getBoundingClientRect(), top = $('.site-head', win.document)?.offsetHeight || 0;
      if (b.top < top + 8 || b.bottom > win.innerHeight - 24) win.scrollTo({ top: win.scrollY + b.top - top - (win.innerHeight - top) / 3 });
    }, 60);
  };
  new ResizeObserver(settle).observe(panel);
  window.visualViewport?.addEventListener('resize', settle);
  panel.addEventListener('pointerdown', ev => { if (typing) ev.preventDefault(); });
  panel.addEventListener('mousedown', ev => { if (typing) ev.preventDefault(); }); // the keyboard stays open while a button is tapped
  const room = () => { // on phones the preview fills what the bars leave free
    pe.style.setProperty('--head', $('.head').offsetHeight + 'px');
    pe.style.setProperty('--from', $('.head').offsetHeight + $('.pbar', pe).offsetHeight + 'px');
  };
  addEventListener('resize', room);
  const press = (all, on) => all.forEach(b => b.setAttribute('aria-pressed', b === on));
  const size = s => { pe.dataset.size = s; press($$('[data-s]', pe), $(`[data-s=${s}]`, pe)); fit(); };
  const speak = l => { close(); pe.dataset.lang = l; press($$('[data-l]', pe), $(`[data-l=${l}]`, pe)); if (last) last = byName.get(last.name.replace(/_(en|sw)$/, '_' + l)) || last; draw(true); };
  const view = v => { if (v === 'edit') { finish(); if (small.matches) { sel = null; paint(); } } pe.dataset.view = v; press($$('[data-v]', pe), $(`[data-v=${v}]`, pe)); if (v === 'look') { document.activeElement?.blur(); room(); setTimeout(() => find(last), 60); } };
  $$('[data-s]', pe).forEach(b => b.addEventListener('click', () => { size(b.dataset.s); setTimeout(() => find(last), 80); }));
  $$('[data-l]', pe).forEach(b => b.addEventListener('click', () => speak(b.dataset.l)));
  $$('[data-v]', pe).forEach(b => b.addEventListener('click', () => view(b.dataset.v)));

  /* ---- typing, saving ---- */
  const boxFor = el => byName.get(el.name) || byName.get(document.getElementById(el.closest?.('.editor')?.dataset.for)?.name);
  form.addEventListener('focusin', ev => { const i = boxFor(ev.target); if (i && i !== last) { last = i; if (!small.matches) find(i); } });
  const touched = ev => { const i = boxFor(ev.target); if (!i) return; last = i; status(); keep(); lists(); later(); };
  form.addEventListener('input', touched);
  form.addEventListener('submit', ev => ev.preventDefault());
  save.addEventListener('click', async () => {
    finish();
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
    if (sel) close();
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
      if (i.type === 'hidden' && i.closest('[data-imgf]')) showPic(i);
    }
    status(n && count() ? 'Not saved yet. These are your changes from last time.' : '');
  } catch { status(); }
  if (small.matches) { size('phone'); view('look'); }
  settle();
  fit();
  draw(true);
})();
