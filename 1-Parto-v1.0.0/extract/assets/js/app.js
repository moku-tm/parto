(function () {
  'use strict';

  const root = document.documentElement;
  const base = document.querySelector('meta[name="parto-base"]')?.content || '';
  const themeKey = root.getAttribute('data-theme-key') || 'parto-theme';
  const EASE = 'cubic-bezier(.32,.72,0,1)';

  const reduceMotion = () => !!(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches);
  const faDigits = (value) => String(value).replace(/[0-9]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
  const faNumber = (n, decimals = 0) =>
    Number(n).toLocaleString('fa-IR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });

  const inits = [];
  let cleanups = [];
  function page(fn) { inits.push(fn); }
  function runPage(scope) {
    cleanups.forEach((c) => { try { c(); } catch (e) {} });
    cleanups = [];
    inits.forEach((fn) => {
      try {
        const c = fn(scope);
        if (typeof c === 'function') cleanups.push(c);
      } catch (e) { console.error(e); }
    });
  }

  const components = {};
  function component(name, init) { components[name] = init; }
  function mountComponents(scope) {
    const unmounts = [];
    (scope || document).querySelectorAll('[data-ui]').forEach((el) => {
      const init = components[el.dataset.ui];
      if (!init || el.partoMounted) return;
      el.partoMounted = true;
      try {
        const unmount = init(el);
        if (typeof unmount === 'function') unmounts.push(() => { unmount(); el.partoMounted = false; });
      } catch (e) { console.error(e); }
    });
    return () => unmounts.forEach((u) => u());
  }
  page(mountComponents);

  window.Parto = { base, faDigits, faNumber, toast, page, component, mountComponents, reduceMotion, closeModal, setSky, navigate: (u) => navigate(u, { push: true }) };

  function setSky(level) {
    const sky = document.querySelector('.sky');
    if (!sky || !level || sky.dataset.sky === level) return;
    sky.dataset.sky = level;
    sky.querySelectorAll('.sky-layer').forEach((l) => l.classList.toggle('is-on', l.classList.contains('sky-' + level)));
  }

  function setTheme(theme, persist = true) {
    root.setAttribute('data-theme', theme);
    if (persist) {
      try { localStorage.setItem(themeKey, theme); } catch (e) {}
    }
    document.querySelectorAll('meta[name="theme-color"]').forEach((m) => {
      m.setAttribute('content', getComputedStyle(document.documentElement).getPropertyValue('--bg').trim());
    });
    document.dispatchEvent(new CustomEvent('parto:theme', { detail: theme }));
  }

  function switchTheme(next, origin) {
    if (next === root.getAttribute('data-theme')) return;
    if (reduceMotion()) { setTheme(next); return; }
    if (!document.startViewTransition) {
      root.classList.add('theme-fade');
      setTheme(next);
      setTimeout(() => root.classList.remove('theme-fade'), 300);
      return;
    }
    const r = origin?.getBoundingClientRect();
    const x = r ? r.left + r.width / 2 : innerWidth;
    const y = r ? r.top + r.height / 2 : 0;
    const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    root.classList.add('vt-theme');
    const t = document.startViewTransition(() => setTheme(next));
    t.ready.then(() => {
      root.animate(
        { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
        { duration: 450, easing: EASE, pseudoElement: '::view-transition-new(root)' }
      );
    }).catch(() => {});
    t.finished.finally(() => root.classList.remove('vt-theme'));
  }

  function closeModal(dlg) {
    if (!dlg || !dlg.open || dlg.classList.contains('is-closing')) return;
    if (reduceMotion()) { dlg.close(); return; }
    dlg.classList.add('is-closing');
    const done = () => { dlg.classList.remove('is-closing'); dlg.close(); };
    dlg.style.transform = '';
    dlg.addEventListener('animationend', done, { once: true });
    setTimeout(() => { if (dlg.open && dlg.classList.contains('is-closing')) done(); }, 500);
  }

  document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-theme-toggle]');
    if (toggle) switchTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark', toggle);

    const set = e.target.closest('[data-theme-set]');
    if (set) switchTheme(set.getAttribute('data-theme-set'), set);

    const open = e.target.closest('[data-open-modal]');
    if (open) {
      const dlg = document.getElementById(open.getAttribute('data-open-modal'));
      if (dlg && typeof dlg.showModal === 'function') dlg.showModal();
    }

    const close = e.target.closest('[data-close-modal]');
    if (close) closeModal(close.closest('dialog'));

    if (e.target instanceof HTMLDialogElement) closeModal(e.target);
  });
  document.addEventListener('cancel', (e) => {
    if (e.target instanceof HTMLDialogElement && !reduceMotion()) { e.preventDefault(); closeModal(e.target); }
  }, true);

  let drag = null;
  document.addEventListener('pointerdown', (e) => {
    const dlg = e.target.closest('dialog.modal[open]');
    if (!dlg || innerWidth > 640 || dlg.scrollTop > 0 || e.target.closest('a, button, input, select, textarea')) return;
    drag = { dlg, y: e.clientY, dy: 0, t: performance.now() };
    dlg.style.transition = 'none';
  });
  document.addEventListener('pointermove', (e) => {
    if (!drag) return;
    drag.dy = Math.max(0, e.clientY - drag.y);
    drag.dlg.style.transform = `translateY(${drag.dy}px)`;
  });
  const endDrag = () => {
    if (!drag) return;
    const { dlg, dy, t } = drag;
    drag = null;
    const fast = dy / Math.max(1, performance.now() - t) > 0.6;
    dlg.style.transition = 'transform 280ms cubic-bezier(.32,.72,0,1)';
    if (dy > 110 || (fast && dy > 30)) {
      dlg.style.transform = 'translateY(100%)';
      setTimeout(() => { dlg.close(); dlg.style.transform = ''; dlg.style.transition = ''; }, 280);
    } else {
      dlg.style.transform = '';
      setTimeout(() => { dlg.style.transition = ''; }, 300);
    }
  };
  document.addEventListener('pointerup', endDrag);
  document.addEventListener('pointercancel', endDrag);

  const mq = window.matchMedia ? matchMedia('(prefers-color-scheme: dark)') : null;
  mq?.addEventListener?.('change', (ev) => {
    let saved = null;
    try { saved = localStorage.getItem(themeKey); } catch (e) {}
    if (!saved && !root.hasAttribute('data-default-theme')) setTheme(ev.matches ? 'dark' : 'light', false);
  });

  function dismiss(el) {
    el.classList.add('is-leaving');
    setTimeout(() => el.remove(), 300);
  }
  function toastBox() {
    let box = document.querySelector('.toasts');
    if (!box) {
      box = document.createElement('div');
      box.className = 'toasts';
      box.setAttribute('role', 'status');
      box.setAttribute('aria-live', 'polite');
      document.body.appendChild(box);
    }
    return box;
  }
  function armToast(el, i = 0) {
    el.addEventListener('click', () => dismiss(el));
    setTimeout(() => dismiss(el), 4500 + i * 400);
  }
  function toast(message, type = 'info') {
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.textContent = message;
    toastBox().appendChild(el);
    armToast(el);
  }

  const sliders = new Set();
  function initSliders(scope) {
    scope.querySelectorAll('[data-slider]').forEach((box) => {
      if (box.dataset.sliderReady) return;
      box.dataset.sliderReady = '1';
      const items = () => Array.from(box.children).filter((c) =>
        !c.classList.contains('slider-ind') && c.matches('a, button') && c.offsetParent !== null && !c.classList.contains('rail-expand'));
      let ind = box.querySelector(':scope > .slider-ind');
      if (!ind) {
        ind = document.createElement('span');
        ind.className = 'slider-ind';
        ind.setAttribute('aria-hidden', 'true');
        box.prepend(ind);
      }
      const place = (target, animate) => {
        if (!target) { box.classList.remove('has-indicator'); return; }
        const b = box.getBoundingClientRect();
        const t = target.getBoundingClientRect();
        if (!t.width) return;
        box.classList.toggle('no-anim', !animate);
        ind.style.width = t.width + 'px';
        ind.style.height = t.height + 'px';
        const x = t.left - b.left + box.scrollLeft - box.clientLeft;
        const y = t.top - b.top + box.scrollTop - box.clientTop;
        ind.style.transform = `translate(${x}px, ${y}px)`;
        box.classList.add('has-indicator');
      };
      const active = () => items().find((i) => i.classList.contains('is-active'));
      const entry = { box, place: (animate) => place(active(), animate), ro: null };
      place(active(), false);
      box.addEventListener('click', (e) => {
        const item = e.target.closest('a, button');
        if (item && items().includes(item) && item.tagName === 'A') place(item, !reduceMotion());
      });
      if (window.ResizeObserver) { entry.ro = new ResizeObserver(() => entry.place(false)); entry.ro.observe(box); }
      sliders.add(entry);
    });
  }
  function placeSliders(animate) {
    sliders.forEach((s) => {
      if (!s.box.isConnected) { s.ro?.disconnect(); sliders.delete(s); return; }
      s.place(animate);
    });
  }
  window.addEventListener('resize', () => placeSliders(false));
  document.fonts?.ready?.then(() => placeSliders(false));
  document.addEventListener('parto:tab', () => placeSliders(!reduceMotion()));

  function initCountUp(scope) {
    if (reduceMotion()) return;
    scope.querySelectorAll('[data-count]').forEach((n) => {
      const target = parseFloat(n.getAttribute('data-count'));
      const dec = parseInt(n.getAttribute('data-dec') || '0', 10);
      n.removeAttribute('data-count');
      if (!isFinite(target)) return;
      const start = performance.now();
      const dur = 900;
      const tick = (now) => {
        const p = Math.min(1, (now - start) / dur);
        n.textContent = faNumber(target * (1 - Math.pow(1 - p, 3)), dec);
        if (p < 1) requestAnimationFrame(tick);
      };
      n.textContent = faNumber(0, dec);
      requestAnimationFrame(tick);
    });
  }

  function enterOnce() {
    const main = document.querySelector('.page-root');
    if (!main || reduceMotion()) return;
    const items = [];
    Array.from(main.children).forEach((el) => {
      if (el.matches('script, dialog')) return;
      if (el.classList.contains('modules')) items.push(...Array.from(el.children));
      else items.push(el);
    });
    items.forEach((el, i) => { el.style.setProperty('--i', Math.min(i, 12)); el.classList.add('enter-item'); });
    setTimeout(() => items.forEach((el) => el.classList.remove('enter-item')), 1200);
  }

  page((scope) => { initSliders(scope); initCountUp(scope); });

  const mainEl = () => document.querySelector('.page-root');
  const shell = () => mainEl()?.dataset.shell || '';
  let navIndex = 0;
  let inflight = null;

  function sameOriginUrl(href) {
    try {
      const u = new URL(href, location.href);
      return u.origin === location.origin ? u : null;
    } catch (e) { return null; }
  }
  function routable(u) {
    const p = u.pathname.slice(base.length);
    return !/^\/(assets|api|sw\.js|install|manifest|favicon)/.test(p) && !/\.[a-z0-9]{2,5}$/i.test(p);
  }

  function progress() {
    let bar = document.querySelector('.nav-progress');
    if (!bar) {
      bar = document.createElement('div');
      bar.className = 'nav-progress';
      bar.setAttribute('aria-hidden', 'true');
      document.body.appendChild(bar);
    }
    bar.classList.remove('is-on', 'is-done');
    const timer = setTimeout(() => { void bar.offsetWidth; bar.classList.add('is-on'); }, 300);
    return () => {
      clearTimeout(timer);
      if (bar.classList.contains('is-on')) {
        bar.classList.add('is-done');
        setTimeout(() => bar.classList.remove('is-on', 'is-done'), 500);
      }
    };
  }

  function setActiveNav(key) {
    document.querySelectorAll('[data-nav-key]').forEach((a) => {
      const on = key !== '' && a.dataset.navKey === key;
      a.classList.toggle('is-active', on);
      if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
  }

  async function navigate(url, opts = {}) {
    const { push = true, dir = 'forward', method = 'GET', body = null, scroll = 0 } = opts;
    const main = mainEl();
    if (!main) { location.assign(url); return false; }
    if (inflight) inflight.abort();
    const ctrl = new AbortController();
    inflight = ctrl;
    const done = progress();
    try {
      const res = await fetch(url, {
        method, body, signal: ctrl.signal, credentials: 'same-origin', redirect: 'follow',
        headers: { 'X-Parto-Partial': '1', Accept: 'text/html' },
      });
      const finalUrl = res.url || url;
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const part = doc.getElementById('parto-partial');
      if (!part || part.dataset.layout !== shell() || (part.dataset.user || '0') !== (document.body.dataset.user || '0')) {
        location.assign(finalUrl);
        return false;
      }
      const content = part.querySelector('[data-partial-content]');
      const target = new URL(finalUrl, location.href);
      if (push) {
        history.replaceState({ ...(history.state || {}), scroll: scrollY, idx: navIndex }, '');
        navIndex += 1;
        history.pushState({ scroll: 0, idx: navIndex }, '', target.href);
      } else if (method !== 'GET') {
        history.replaceState({ scroll: 0, idx: navIndex }, '', target.href);
      }

      const swap = () => {
        main.replaceChildren(...Array.from(content.childNodes));
        document.title = part.dataset.title || document.title;
        if (part.dataset.sky) setSky(part.dataset.sky);
        setActiveNav(part.dataset.nav || '');
        part.querySelectorAll('.toast').forEach((t, i) => { toastBox().appendChild(t); armToast(t, i); });
        placeSliders(false);
        window.scrollTo(0, scroll);
        runPage(main);
      };

      if (document.startViewTransition && !reduceMotion()) {
        root.classList.add('vt-nav');
        root.dataset.navDir = dir;
        const t = document.startViewTransition(swap);
        t.finished.finally(() => { root.classList.remove('vt-nav'); delete root.dataset.navDir; });
        await t.updateCallbackDone;
      } else {
        swap();
      }
      main.focus?.({ preventScroll: true });
      return true;
    } catch (e) {
      if (e.name === 'AbortError') return false;
      if (method === 'GET') location.assign(url); else location.reload();
      return false;
    } finally {
      done();
      if (inflight === ctrl) inflight = null;
    }
  }

  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target.closest('a[href]');
    if (!a || !mainEl()) return;
    if (a.target && a.target !== '_self') return;
    if (a.hasAttribute('download') || a.dataset.noSpa !== undefined || a.closest('[data-no-spa]')) return;
    const u = sameOriginUrl(a.getAttribute('href'));
    if (!u || !routable(u)) return;
    if (u.pathname === location.pathname && u.search === location.search && u.hash) return;
    e.preventDefault();
    navigate(u.href, { push: true, dir: 'forward' });
  });

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || e.defaultPrevented || !mainEl()) return;
    if (form.target && form.target !== '_self') return;
    if (form.dataset.noSpa !== undefined) return;
    const u = sameOriginUrl(form.getAttribute('action') || location.href);
    if (!u || !routable(u)) return;
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    const data = new FormData(form, e.submitter || undefined);
    e.preventDefault();
    if (method === 'GET') {
      u.search = new URLSearchParams(data).toString();
      navigate(u.href, { push: true });
    } else {
      form.querySelectorAll('[type=submit]').forEach((b) => { b.disabled = true; });
      navigate(u.href, { push: true, method: 'POST', body: data }).finally(() => {
        if (form.isConnected) form.querySelectorAll('[type=submit]').forEach((b) => { b.disabled = false; });
      });
    }
  });

  window.addEventListener('popstate', (e) => {
    if (!mainEl()) return;
    const st = e.state || {};
    const idx = typeof st.idx === 'number' ? st.idx : 0;
    const dir = idx < navIndex ? 'back' : 'forward';
    navIndex = idx;
    navigate(location.href, { push: false, dir, scroll: st.scroll || 0 });
  });

  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';

  document.addEventListener('DOMContentLoaded', () => {
    history.replaceState({ scroll: scrollY, idx: 0 }, '');
    document.querySelectorAll('.toast').forEach((el, i) => armToast(el, i));
    initSliders(document);
    enterOnce();
    runPage(document);
  });

  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register(base + '/sw.js', { scope: base + '/' }).catch(() => {});
    });
  }
})();
