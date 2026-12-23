/* TCRIC public website. No libraries. The pages work without this file; it adds movement and convenience. */
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const root = document.documentElement;

  /* Header: shrink on scroll, phone menu, drop-downs */
  const top = $('.site-head');
  const onScroll = () => top.classList.toggle('small', scrollY > 40);
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  const burger = $('.burger');
  const setMenu = open => {
    root.classList.toggle('menu-open', open);
    burger.setAttribute('aria-expanded', open);
  };
  burger.addEventListener('click', () => setMenu(!root.classList.contains('menu-open')));
  const drops = $$('.nav .has > button');
  drops.forEach(b => b.addEventListener('click', () => {
    const open = b.getAttribute('aria-expanded') !== 'true';
    drops.forEach(o => o.setAttribute('aria-expanded', o === b && open));
  }));
  document.addEventListener('click', ev => {
    if (!ev.target.closest('.nav .has')) drops.forEach(b => b.setAttribute('aria-expanded', false));
  });
  document.addEventListener('keydown', ev => {
    if (ev.key !== 'Escape') return;
    const open = drops.find(b => b.getAttribute('aria-expanded') === 'true');
    if (open) { open.setAttribute('aria-expanded', false); open.focus(); }
    else if (root.classList.contains('menu-open')) { setMenu(false); burger.focus(); }
  });

  /* Reveal headings and cards as they come into view */
  const cards = $$('.grid2 > *, .grid3 > *, .grid4 > *, .week > *, .arches > *, .ccards > *, .socialcards > *');
  cards.forEach(c => {
    c.classList.add('rise');
    c.style.setProperty('--d', (([...c.parentNode.children].indexOf(c) % 4) * 0.08) + 's');
  });
  if (!calm && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver(list => list.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    }), { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });
    $$('.reveal-text, .rise').forEach(el => io.observe(el));
  } else {
    $$('.reveal-text, .rise').forEach(el => el.classList.add('in'));
  }

  /* Cards lean gently towards the mouse */
  if (!calm && matchMedia('(hover: hover) and (pointer: fine)').matches) {
    $$('.tilt').forEach(el => {
      el.addEventListener('pointermove', ev => {
        const r = el.getBoundingClientRect();
        const x = (ev.clientX - r.left) / r.width - 0.5;
        const y = (ev.clientY - r.top) / r.height - 0.5;
        el.style.transform = `perspective(900px) rotateX(${(-y * 5).toFixed(2)}deg) rotateY(${(x * 6).toFixed(2)}deg)`;
      });
      el.addEventListener('pointerleave', () => { el.style.transform = ''; });
    });
  }

  /* Hero: slides, depth on mouse move */
  const hero = $('[data-hero]');
  if (hero) {
    const slides = $$('.hslide', hero), pics = $$('.hbg', hero), dots = $$('.dot', hero);
    let at = 0, timer = 0;
    const load = i => {
      const im = pics[i] && $('img[data-src]', pics[i]);
      if (!im) return;
      if (im.dataset.srcset) im.srcset = im.dataset.srcset;
      im.src = im.dataset.src;
      im.removeAttribute('data-src');
    };
    const go = n => {
      at = (n + slides.length) % slides.length;
      load(at);
      slides.forEach((s, i) => {
        s.classList.toggle('on', i === at);
        s.inert = i !== at;
        s.setAttribute('aria-hidden', i !== at);
      });
      pics.forEach((p, i) => p.classList.toggle('on', i === at));
      dots.forEach((d, i) => { d.classList.toggle('on', i === at); d.setAttribute('aria-current', i === at); });
      load((at + 1) % slides.length);
    };
    const play = () => { clearInterval(timer); if (!calm && slides.length > 1) timer = setInterval(() => document.hidden || go(at + 1), 7000); };
    const hand = n => { go(n); play(); };
    $('[data-prev]', hero)?.addEventListener('click', () => hand(at - 1));
    $('[data-next]', hero)?.addEventListener('click', () => hand(at + 1));
    dots.forEach(d => d.addEventListener('click', () => hand(+d.dataset.go)));
    hero.addEventListener('focusin', () => clearInterval(timer));
    hero.addEventListener('pointerenter', ev => ev.pointerType === 'mouse' && clearInterval(timer));
    hero.addEventListener('pointerleave', play);
    let sx = 0;
    hero.addEventListener('touchstart', ev => { sx = ev.touches[0].clientX; }, { passive: true });
    hero.addEventListener('touchend', ev => { const d = ev.changedTouches[0].clientX - sx; if (Math.abs(d) > 60) hand(at + (d < 0 ? 1 : -1)); }, { passive: true });
    if (slides.length > 1) addEventListener('load', () => setTimeout(() => { load(1); play(); }, 2500));

    if (!calm && matchMedia('(pointer: fine)').matches) {
      const layers = $$('[data-depth]', hero);
      hero.addEventListener('pointermove', ev => {
        const x = ev.clientX / innerWidth - 0.5, y = ev.clientY / innerHeight - 0.5;
        layers.forEach(l => {
          const d = +l.dataset.depth;
          const turn = l.classList.contains('hero-logo') ? ` rotateY(${(x * 24).toFixed(1)}deg) rotateX(${(-y * 18).toFixed(1)}deg)` : '';
          l.style.transform = `translate3d(${(x * d).toFixed(1)}px,${(y * d).toFixed(1)}px,0)${turn}`;
        });
      });
    }
  }

  /* Next-service countdown, corrected to the server's clock */
  const cd = $('[data-countdown]');
  if (cd) {
    const list = JSON.parse(cd.dataset.countdown);
    const skew = +cd.dataset.now * 1000 - Date.now();
    const label = $('[data-label]', cd);
    const tick = () => {
      const now = (Date.now() + skew) / 1000;
      const s = list.find(x => x.e > now);
      if (!s) return;
      const live = s.s <= now;
      const left = Math.max(0, Math.floor(s.s - now));
      const text = (el, v) => { if (el.textContent !== v) el.textContent = v; };
      text(label, live ? label.dataset.live : label.dataset.next);
      text($('[data-name]', cd), s.n);
      text($('[data-when]', cd), s.w);
      const v = { days: Math.floor(left / 86400), hours: Math.floor(left / 3600) % 24, minutes: Math.floor(left / 60) % 60, seconds: left % 60 };
      for (const u in v) text($(`[data-u=${u}]`, cd), String(v[u]).padStart(2, '0'));
    };
    tick();
    setInterval(tick, 1000);
  }

  /* YouTube: load the real player only when someone presses play */
  $$('.video[data-yt]').forEach(v => $('a', v).addEventListener('click', ev => {
    if (!v.dataset.yt || ev.ctrlKey || ev.metaKey) return;
    ev.preventDefault();
    const f = document.createElement('iframe');
    f.src = `https://www.youtube-nocookie.com/embed/${v.dataset.yt}?autoplay=1&rel=0`;
    f.title = $('a', v).getAttribute('aria-label');
    f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    f.allowFullscreen = true;
    v.replaceChildren(f);
    f.focus();
  }));

  /* Install as an app. Browsers that can install tell us so; the others get the written steps. */
  const swFile = $('script[data-sw]')?.dataset.sw, inside = window !== window.parent;
  if (swFile && !inside && 'serviceWorker' in navigator) addEventListener('load', () => navigator.serviceWorker.register(swFile).catch(() => {}));
  const memo = v => { try { return v === undefined ? localStorage.app : v ? (localStorage.app = 1) : localStorage.removeItem('app'); } catch { return null; } };
  const running = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  const installed = yes => {
    $$('[data-install]').forEach(x => { x.hidden = yes; });
    $$('[data-installed]').forEach(x => { x.hidden = !yes; });
  };
  if (running || memo()) installed(true);
  const now = $$('[data-install-now]');
  let ask = null;
  addEventListener('beforeinstallprompt', ev => { // only fires while the app is not on this device
    ev.preventDefault();
    ask = ev;
    memo(false);
    installed(false);
    now.forEach(b => { b.hidden = false; b.nextElementSibling?.classList.add('second'); });
  });
  const install = async () => { // true once the browser has taken care of it
    if (!ask) return false;
    const q = ask;
    ask = null; // the question can be asked once; the written steps stay
    now.forEach(x => { x.hidden = true; x.nextElementSibling?.classList.remove('second'); });
    q.prompt();
    return (await q.userChoice)?.outcome === 'accepted';
  };
  now.forEach(b => b.addEventListener('click', install));
  addEventListener('appinstalled', () => { memo(true); installed(true); });
  const ua = navigator.userAgent;
  const mine = /android/i.test(ua) ? 'android' : /iphone|ipad|ipod/i.test(ua) || (/macintosh/i.test(ua) && navigator.maxTouchPoints > 1) ? 'iphone' : 'computer';
  $(`[data-device=${mine}]`)?.classList.add('mine');
  const pop = $('[data-app-box]');
  if (pop?.showModal) {
    const tabs = $$('[role=tab]', pop);
    const pick = tab => tabs.forEach(o => {
      o.setAttribute('aria-selected', o === tab);
      o.tabIndex = o === tab ? 0 : -1;
      document.getElementById(o.getAttribute('aria-controls')).hidden = o !== tab;
    });
    pick($(`[data-tab=${mine}]`, pop));
    tabs.forEach((o, i) => {
      o.addEventListener('click', () => pick(o));
      o.addEventListener('keydown', ev => {
        const step = { ArrowRight: 1, ArrowLeft: -1 }[ev.key];
        if (!step) return;
        const to = tabs[(i + step + tabs.length) % tabs.length];
        pick(to);
        to.focus();
      });
    });
    $$('[data-app-open]').forEach(a => a.addEventListener('click', async ev => {
      if (ev.ctrlKey || ev.metaKey || ev.shiftKey) return;
      ev.preventDefault();
      if (await install()) return;
      setMenu(false);
      pop.showModal();
    }));
    $('[data-app-close]', pop).addEventListener('click', () => pop.close());
    pop.addEventListener('click', ev => ev.target === pop && pop.close());
  }

  /* Counting visits, and the question about the cookie. The page editor and the admin are never counted. */
  const count = $('script[data-count]');
  const tell = more => count && fetch(count.dataset.count, { method: 'POST', body: new URLSearchParams(more), keepalive: true }).catch(() => {});
  if (count && !inside) {
    const view = () => tell({
      do: 'view', page: count.dataset.page, lang: root.lang, from: document.referrer,
      tag: new URLSearchParams(location.search).get('utm_source') || (location.search.includes('fbclid=') ? 'facebook' : ''),
      app: running ? 1 : 0, touch: navigator.maxTouchPoints > 1 ? 1 : 0, zone: Intl.DateTimeFormat().resolvedOptions().timeZone || '',
    });
    document.prerendering ? document.addEventListener('prerenderingchange', view, { once: true }) : view();
  }
  const cookies = $('#cookies:not(.still)');
  if (cookies && !inside) {
    const room = () => root.style.setProperty('--ask', cookies.hidden ? '0px' : cookies.offsetHeight + 12 + 'px'); // the WhatsApp button moves up
    const open = yes => { cookies.hidden = !yes; room(); };
    addEventListener('resize', room);
    if ('open' in cookies.dataset) open(true);
    $('[data-cookies]')?.addEventListener('click', () => { open(true); $('button', cookies).focus(); });
    $$('[data-cookie]', cookies).forEach(b => b.addEventListener('click', () => { tell({ do: b.dataset.cookie }); open(false); }));
  }

  /* Copy link */
  $$('[data-copy]').forEach(b => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.copy); }
    catch { const i = document.createElement('input'); i.value = b.dataset.copy; document.body.append(i); i.select(); document.execCommand('copy'); i.remove(); }
    const old = b.innerHTML;
    b.textContent = b.dataset.done;
    setTimeout(() => { b.innerHTML = old; }, 1800);
  }));

  /* Photo viewer */
  const box = $('[data-lightbox]');
  if (box && window.HTMLDialogElement) {
    const links = $$('a', box);
    const icon = d => `<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="${d}"/></svg>`;
    const lb = document.createElement('dialog');
    lb.className = 'lb';
    lb.innerHTML = `<img alt=""><p></p><button class="round x">${icon('M6 6l12 12M18 6 6 18')}</button><button class="round p">${icon('m15 6-6 6 6 6')}</button><button class="round n">${icon('m9 6 6 6-6 6')}</button>`;
    document.body.append(lb);
    $('.x', lb).setAttribute('aria-label', box.dataset.close);
    $('.p', lb).setAttribute('aria-label', box.dataset.prev);
    $('.n', lb).setAttribute('aria-label', box.dataset.next);
    let i = 0;
    const show = n => {
      i = (n + links.length) % links.length;
      $('img', lb).src = links[i].href;
      $('img', lb).alt = $('img', links[i]).alt;
      $('p', lb).textContent = links[i].dataset.caption;
    };
    links.forEach((a, n) => a.addEventListener('click', ev => { ev.preventDefault(); show(n); lb.showModal(); }));
    $('.x', lb).onclick = () => lb.close();
    $('.p', lb).onclick = () => show(i - 1);
    $('.n', lb).onclick = () => show(i + 1);
    lb.addEventListener('click', ev => ev.target === lb && lb.close());
    lb.addEventListener('keydown', ev => { if (ev.key === 'ArrowLeft') show(i - 1); if (ev.key === 'ArrowRight') show(i + 1); });
  }
})();
