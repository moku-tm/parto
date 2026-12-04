(function () {
  'use strict';

  const P = window.Parto;
  if (!P || !(document.body.classList.contains('public') || document.body.classList.contains('admin'))) return;

  const layout = document.querySelector('[data-layout]');
  const content = document.getElementById('main');
  const headTitle = document.querySelector('[data-head-title]');
  const fab = document.querySelector('[data-fab]');
  const quick = document.querySelector('[data-quick-menu]');
  const searchDlg = document.getElementById('search-sheet');

  const readLoc = () => {
    const m = document.cookie.match(/(?:^|;\s*)parto_loc=([^;]*)/);
    if (!m) return null;
    try { const v = JSON.parse(decodeURIComponent(m[1])); return v && v.slug ? v : null; } catch (e) { return null; }
  };
  const locLabel = (v) => v ? (v.city && v.city !== v.slug ? v.city : v.slug) + (v.src === 'gps' ? ' · GPS' : v.src === 'ip' ? ' · از روی IP' : v.src === 'pick' ? ' · انتخاب خودت' : ' · پیش‌فرض') : 'هنوز پیدا نشده';
  const paintLoc = () => document.querySelectorAll('[data-loc-label]').forEach((n) => { n.textContent = locLabel(readLoc()); });
  const token = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const postLoc = async (fields) => {
    const body = new FormData();
    Object.entries(fields).forEach(([k, v]) => body.append(k, String(v)));
    body.append('_token', token());
    const res = await fetch(P.base + '/api/locate', { method: 'POST', body, credentials: 'same-origin', headers: { 'X-CSRF-Token': token(), Accept: 'application/json' } });
    const json = await res.json().catch(() => ({}));
    if (!res.ok || !json.ok) throw new Error(json.error || 'locate');
    return json.location;
  };
  const gps = () => new Promise((resolve) => {
    if (!navigator.geolocation) { resolve(null); return; }
    let done = false;
    const end = (v) => { if (!done) { done = true; resolve(v); } };
    setTimeout(() => end(null), 12000);
    navigator.geolocation.getCurrentPosition((p) => end({ lat: p.coords.latitude, lng: p.coords.longitude }), () => end(null), { enableHighAccuracy: false, timeout: 10000, maximumAge: 3600000 });
  });
  const askDlg = document.getElementById('loc-ask');
  const permState = async () => {
    try { return (await navigator.permissions.query({ name: 'geolocation' })).state; } catch (e) { return 'prompt'; }
  };
  const ask = () => new Promise((resolve) => {
    if (!askDlg || typeof askDlg.showModal !== 'function') { resolve(true); return; }
    let settled = false;
    const done = (v) => {
      if (settled) return;
      settled = true;
      askDlg.removeEventListener('click', onClick);
      askDlg.removeEventListener('close', onClose);
      if (askDlg.open) askDlg.close();
      resolve(v);
    };
    const onClick = (e) => {
      const b = e.target.closest('[data-loc-ask]');
      if (b) { e.preventDefault(); done(b.dataset.locAsk === 'yes'); }
      else if (e.target === askDlg) done(false);
    };
    const onClose = () => done(false);
    askDlg.addEventListener('click', onClick);
    askDlg.addEventListener('close', onClose);
    askDlg.showModal();
    askDlg.querySelector('[data-loc-ask="yes"]')?.focus();
  });
  const allowGps = async (manual) => {
    if (!navigator.geolocation) return false;
    const st = await permState();
    if (st === 'granted') return true;
    if (st === 'denied') {
      if (manual) P.toast('دسترسی موقعیت در مرورگر بسته است؛ فعلاً از روی IP پیدا می‌کنیم', 'info');
      return false;
    }
    let saved = '';
    try { saved = localStorage.getItem('parto-loc-ask') || ''; } catch (e) {}
    if (!manual && saved === 'no') return false;
    const ok = await ask();
    try { localStorage.setItem('parto-loc-ask', ok ? 'yes' : 'no'); } catch (e) {}
    return ok;
  };
  let locating = false;
  const locate = async (manual) => {
    if (locating) return;
    locating = true;
    const before = readLoc();
    try {
      const point = (await allowGps(manual)) ? await gps() : null;
      const loc = await postLoc(point ? { mode: 'gps', lat: point.lat, lng: point.lng } : { mode: 'ip' });
      paintLoc();
      document.dispatchEvent(new CustomEvent('parto:located', { detail: loc }));
      if (manual || !before || before.slug !== loc.slug) {
        P.toast(loc.source === 'default' ? 'موقعیتت پیدا نشد؛ فعلاً تهران در نظر گرفته شد' : 'موقعیتت ثبت شد: ' + (loc.city || loc.province), loc.source === 'default' ? 'info' : 'success');
      }
      const onHome = layout && layout.classList.contains('is-home') && !new URLSearchParams(location.search).get('c');
      if (onHome && (!before || before.slug !== loc.slug)) P.navigate(location.pathname);
    } catch (e) {
      if (manual) P.toast('الان نشد موقعیت رو پیدا کنم؛ کمی بعد دوباره امتحان کن', 'error');
    } finally {
      locating = false;
    }
  };
  if (document.body.classList.contains('public')) {
    paintLoc();
    const cur = readLoc();
    let tried = false;
    try { tried = sessionStorage.getItem('parto-loc-try') === '1'; sessionStorage.setItem('parto-loc-try', '1'); } catch (e) {}
    if (!cur || (cur.src === 'default' && !tried)) setTimeout(() => locate(false), 600);
    document.addEventListener('click', (e) => { if (e.target.closest('[data-locate-again]')) { e.preventDefault(); locate(true); } });
  }

  const closeQuick = () => quick && quick.classList.add('hidden');
  if (fab && layout) {
    const place = () => {
      const r = layout.getBoundingClientRect();
      document.documentElement.style.setProperty('--frame-l', Math.round(r.left) + 'px');
      document.documentElement.style.setProperty('--frame-b', Math.round(window.innerHeight - r.bottom) + 'px');
    };
    place();
    window.addEventListener('resize', place);
    if (window.ResizeObserver) new ResizeObserver(place).observe(layout);
  }
  if (fab && quick) {
    fab.addEventListener('click', (e) => { e.stopPropagation(); quick.classList.toggle('hidden'); });
    document.addEventListener('click', (e) => { if (!quick.contains(e.target) || e.target.closest('a, button')) closeQuick(); });
  }

  if (searchDlg) {
    const input = searchDlg.querySelector('[data-search-input]');
    const items = Array.from(searchDlg.querySelectorAll('[data-search-item]'));
    const none = searchDlg.querySelector('[data-search-empty]');
    const norm = (s) => String(s || '').replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/\u200c/g, ' ').trim();
    const filter = () => {
      const t = norm(input.value);
      let shown = 0;
      items.forEach((it) => { const on = !t || norm(it.dataset.searchItem).includes(t); it.classList.toggle('hidden', !on); if (on) shown++; });
      none.classList.toggle('hidden', shown > 0);
      items.forEach((it) => it.classList.remove('sel'));
      const first = items.find((it) => !it.classList.contains('hidden'));
      if (first && t) first.classList.add('sel');
    };
    input.addEventListener('input', filter);
    input.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter') return;
      const first = items.find((it) => !it.classList.contains('hidden'));
      if (first) { e.preventDefault(); first.click(); }
    });
    new MutationObserver(() => { if (searchDlg.open) { input.value = ''; filter(); setTimeout(() => input.focus(), 30); } }).observe(searchDlg, { attributes: true, attributeFilter: ['open'] });
    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        if (!searchDlg.open && typeof searchDlg.showModal === 'function') searchDlg.showModal();
      }
    });
  }

  function initFilter(scope) {
    const bar = scope.querySelector('[data-filter]');
    const grid = scope.querySelector('[data-course-grid]');
    if (!bar || !grid) return undefined;
    const cards = Array.from(grid.querySelectorAll('.course-card'));
    const none = grid.querySelector('[data-filter-empty]');
    const expand = scope.querySelector('[data-expand-grid]');
    const label = scope.querySelector('[data-expand-label]');
    const allText = label ? label.textContent : '';
    let level = 'all';
    let open = false;
    const apply = () => {
      let n = 0;
      cards.forEach((c) => {
        const match = level === 'all' || c.dataset.level === level;
        const show = match && (open || level !== 'all' || !c.classList.contains('is-extra'));
        c.classList.toggle('hidden', !show);
        if (show) n++;
      });
      if (none) none.classList.toggle('hidden', n > 0);
      if (expand) expand.classList.toggle('hidden', level !== 'all');
      if (label) label.textContent = open ? 'کمتر' : allText;
    };
    const onBar = (e) => {
      const b = e.target.closest('[data-filter-level]');
      if (!b) return;
      level = b.dataset.filterLevel;
      bar.querySelectorAll('[data-filter-level]').forEach((x) => { const on = x === b; x.classList.toggle('active', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      apply();
    };
    const onExpand = () => { open = !open; apply(); };
    bar.addEventListener('click', onBar);
    if (expand) expand.addEventListener('click', onExpand);
    apply();
    return () => { bar.removeEventListener('click', onBar); if (expand) expand.removeEventListener('click', onExpand); };
  }

  P.page((scope) => {
    closeQuick();
    const root = (scope === document ? content : scope) || content;
    const mod = root?.querySelector('[data-mod]')?.dataset.mod || '';
    if (layout) {
      layout.dataset.mod = mod;
      layout.classList.toggle('is-home', mod === 'home');
    }
    if (fab) fab.classList.toggle('hidden', mod === 'assistant');
    if (headTitle) headTitle.textContent = (document.title || '').replace(/\s*·\s*پرتو$/, '');
    if (content && scope !== document) content.scrollTop = 0;
    return initFilter(root || document);
  });
})();
