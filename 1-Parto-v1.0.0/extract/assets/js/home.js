(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const fa = (n) => P.faDigits(String(n));
  const faHour = (h) => fa(String(h % 24).padStart(2, '0') + ':00');
  const ICONS = (document.querySelector('use[href*="icons.svg"]')?.getAttribute('href') || (P.base + '/assets/icons/icons.svg#')).split('#')[0];
  const icon = (id, cls = 'icon icon-md') =>
    `<svg class="${cls}" aria-hidden="true" focusable="false"><use href="${ICONS}#${id}"></use></svg>`;

  function drawRings(scope) {
    const bars = $$('.ring-bar[data-ring]', scope);
    if (!bars.length) return;
    if (P.reduceMotion()) return;
    bars.forEach((b) => {
      b.style.transition = 'none';
      b.setAttribute('stroke-dashoffset', '100');
    });
    requestAnimationFrame(() => requestAnimationFrame(() => {
      bars.forEach((b, i) => {
        b.style.transition = `stroke-dashoffset 900ms cubic-bezier(.32,.72,0,1) ${120 + i * 80}ms`;
        b.setAttribute('stroke-dashoffset', String(100 - parseFloat(b.dataset.ring || '0')));
      });
    }));
  }
  function setRing(wrap, pct, level) {
    const svg = wrap?.querySelector('svg.ring');
    const bar = wrap?.querySelector('.ring-bar');
    if (!svg || !bar) return;
    svg.setAttribute('data-level', level);
    bar.dataset.ring = String(pct);
    bar.style.transition = P.reduceMotion() ? 'none' : 'stroke-dashoffset 600ms cubic-bezier(.32,.72,0,1)';
    bar.setAttribute('stroke-dashoffset', String(100 - Math.max(0, Math.min(100, pct))));
  }

  function roll(el, to) {
    const next = fa(to);
    const prev = el.textContent.trim();
    if (prev === next) return;
    if (P.reduceMotion()) { el.textContent = next; return; }
    const len = Math.max(prev.length, next.length);
    const a = prev.padStart(len, ' ');
    const b = next.padStart(len, ' ');
    el.classList.remove('go');
    el.innerHTML = Array.from(b).map((ch, i) =>
      `<span class="d${a[i] !== ch ? ' ch' : ''}"><span>${a[i] === ' ' ? '&nbsp;' : a[i]}</span><span>${ch === ' ' ? '&nbsp;' : ch}</span></span>`
    ).join('');
    void el.offsetWidth;
    el.classList.add('go');
    setTimeout(() => { el.classList.remove('go'); el.textContent = next; }, 460);
  }

  function countTo(el, from, to) {
    if (!el) return;
    if (P.reduceMotion() || from === to) { el.textContent = fa(to); return; }
    const start = performance.now();
    const tick = (now) => {
      const p = Math.min(1, (now - start) / 600);
      const v = Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3)));
      el.textContent = fa(v);
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  }

  function renderModules(box, b) {
    const f = (k) => $(`[data-f="${k}"]`, box);
    const text = (k, v) => { const n = f(k); if (n) n.textContent = v; };

    const banner = f('alert');
    if (banner) {
      banner.classList.toggle('hide', !b.alert);
      if (b.alert) {
        banner.dataset.level = b.alert.level;
        text('alertTitle', b.alert.title);
        text('alertWhere', b.alert.where);
      }
    }

    const hours = f('hours');
    if (hours) {
      hours.innerHTML = b.hours.map((h, i) =>
        `<li class="hour${h.g ? ' is-green' : ''}" data-level="${h.l}">` +
        `<span class="hour-t">${i === 0 ? 'اکنون' : fa(h.h)}</span>${icon(h.g ? 'ti-leaf' : h.i)}` +
        `<span class="hour-v num">${fa(h.r)}٪</span></li>`).join('');
      hours.scrollTo({ left: 0 });
    }

    setRing(f('ringElec'), b.ratio, b.level);
    text('ratio2', fa(b.ratio));
    text('skyWord', b.skyWord);
    setRing(f('ringGas'), b.gas, b.gasLevel);
    text('gas', fa(b.gas));
    text('gasWord', b.gasWord);

    text('aqi', b.aqiDemo ? '—' : fa(b.aqi));
    text('aqiWord', b.aqiDemo ? 'داده نرسیده' : b.aqiWord);
    text('temp', b.tempDemo ? '—' : fa(b.temp));
    text('tempWord', b.tempDemo ? 'داده نرسیده' : 'همین حالا');
    const lv = (k, level) => { const n = f(k); if (n && level) n.dataset.level = level; };
    lv('tElec', b.level);
    lv('tGas', b.gasLevel);
    lv('tAir', b.aqiLevel);
    lv('tTemp', b.temp < 0 ? 'red' : b.temp < 6 ? 'orange' : b.temp < 12 ? 'yellow' : 'green');
    text('aqiLine', b.aqiLine);
    const dot = f('aqiDot');
    if (dot) dot.style.setProperty('--x', Math.max(0, Math.min(100, b.aqi / 2)) + '%');

    const gt = f('greenTime');
    if (gt) gt.innerHTML = b.green ? `${faHour(b.green.from)}<small>تا</small>${faHour(b.green.to)}` : '—';
    text('greenNote', b.green && b.green.past ? 'امروز گذشت؛ فردا هم حدود همین ساعت‌هاست' : 'ماشین لباسشویی و اتو رو بذار این ساعت‌ها');

    const sup = $('[data-support]', box);
    if (sup) {
      sup.dataset.slug = b.slug;
      sup.dataset.today = String(b.today);
      sup.dataset.mine = b.mine ? '1' : '0';
      sup.dataset.alert = b.alert ? String(b.alert.id) : '';
      const forLine = $('[data-f="supportFor"]', sup);
      if (forLine) {
        forLine.textContent = b.alert ? `برای هشدار «${b.alert.title}»` : '';
        forLine.classList.toggle('hide', !b.alert);
      }
      paintSupport(sup, b.today, b.mine, false);
    }
    text('actText', b.act);
    box.dataset.slug = b.slug;
  }

  function parseBoard(scope) {
    const raw = $('#board', scope);
    try { return raw ? Object.fromEntries(JSON.parse(raw.textContent || '[]').map((b) => [b.slug, b])) : null; } catch (e) { return null; }
  }

  function initPager(scope, board) {
    const head = $('[data-pager]', scope);
    if (!head || !board) return undefined;
    const track = $('[data-track]', head);
    const pages = $$('.wx-page', track);
    const modules = $('[data-modules]', scope);
    let current = $('.wx-page.is-current', track)?.dataset.slug || pages[0]?.dataset.slug;

    const pageOf = (slug) => pages.find((p) => p.dataset.slug === slug);
    const scrollToPage = (slug, smooth) => {
      const pg = pageOf(slug);
      if (!pg) return;
      const dx = pg.getBoundingClientRect().left - track.getBoundingClientRect().left;
      track.scrollBy({ left: dx, behavior: smooth && !P.reduceMotion() ? 'smooth' : 'instant' });
    };

    function select(slug) {
      if (!board[slug] || slug === current) return;
      const prev = board[current];
      const b = board[slug];
      current = slug;
      pages.forEach((p) => {
        const on = p.dataset.slug === slug;
        p.classList.toggle('is-current', on);
        if (on) p.removeAttribute('aria-hidden'); else p.setAttribute('aria-hidden', 'true');
      });
      $$('[data-dot]', head).forEach((d) => {
        const on = d.dataset.dot === slug;
        d.classList.toggle('is-active', on);
        d.setAttribute('aria-selected', on ? 'true' : 'false');
        if (on && d.parentElement.classList.contains('is-many')) {
          const box = d.parentElement;
          box.scrollTo({ left: d.offsetLeft - box.clientWidth / 2 + d.offsetWidth / 2, behavior: 'smooth' });
        }
      });
      const link = $('[data-f="detailUrl"]', head);
      if (link) link.setAttribute('href', b.url);
      P.setSky(b.level);
      countTo($('[data-num]', pageOf(slug)), prev ? prev.ratio : b.ratio, b.ratio);

      if (modules) {
        if (P.reduceMotion()) renderModules(modules, b);
        else {
          modules.classList.add('fade-swap', 'is-out');
          setTimeout(() => { renderModules(modules, b); modules.classList.remove('is-out'); }, 180);
        }
      }
      try {
        const u = new URL(location.href);
        u.searchParams.set('c', slug);
        history.replaceState(history.state, '', u.href);
      } catch (e) {}
      document.cookie = 'parto_c=' + slug + '; path=' + (P.base || '/') + '; max-age=31536000; samesite=lax';
    }

    scrollToPage(current, false);

    let t;
    const settle = () => {
      const mid = track.getBoundingClientRect().left + track.clientWidth / 2;
      let best = null; let bestD = Infinity;
      pages.forEach((p) => {
        const r = p.getBoundingClientRect();
        const d = Math.abs(r.left + r.width / 2 - mid);
        if (d < bestD) { bestD = d; best = p; }
      });
      if (best) select(best.dataset.slug);
    };
    const onScroll = () => { clearTimeout(t); t = setTimeout(settle, 90); };
    track.addEventListener('scroll', onScroll, { passive: true });

    head.addEventListener('click', (e) => {
      const dot = e.target.closest('[data-dot]');
      if (!dot) return;
      e.preventDefault();
      scrollToPage(dot.dataset.dot, true);
    });
    const sheet = document.getElementById('county-sheet');
    const onPick = (e) => {
      const a = e.target.closest('[data-pick]');
      if (!a) return;
      e.preventDefault();
      P.closeModal(sheet);
      scrollToPage(a.dataset.pick, false);
      settle();
    };
    sheet?.addEventListener('click', onPick);
    const onKey = (e) => {
      if (e.target.closest('input, textarea, select') || !(e.key === 'ArrowLeft' || e.key === 'ArrowRight')) return;
      if (!head.contains(document.activeElement) && document.activeElement !== document.body) return;
      const i = pages.findIndex((p) => p.dataset.slug === current);
      const next = pages[i + (e.key === 'ArrowLeft' ? 1 : -1)];
      if (next) scrollToPage(next.dataset.slug, true);
    };
    document.addEventListener('keydown', onKey);
    const onMap = (e) => {
      const slug = e.detail && e.detail.slug;
      if (!slug || !board[slug] || slug === current) return;
      scrollToPage(slug, false);
      settle();
    };
    scope.addEventListener('parto:county', onMap);
    return () => { document.removeEventListener('keydown', onKey); scope.removeEventListener('parto:county', onMap); clearTimeout(t); };
  }

  function paintSupport(box, today, mine, animate) {
    const btn = $('[data-support-btn]', box);
    const bar = $('.support-ring .ring-bar', box);
    const count = $('[data-roll]', box);
    const state = $('[data-f="supportState"]', box);
    const unit = $('[data-f="supportUnit"]', box);
    if (unit) unit.textContent = today > 0 ? 'نفر امروز همراه شده‌اند' : 'امروز هنوز کسی همراه نشده است';
    const calm = !box.dataset.alert;
    if (btn) {
      btn.classList.toggle('is-done', mine);
      btn.classList.toggle('is-calm', calm);
      btn.disabled = calm;
      btn.setAttribute('aria-pressed', mine ? 'true' : 'false');
    }
    if (bar) {
      if (!animate) bar.style.transition = 'none';
      bar.setAttribute('stroke-dashoffset', mine ? '0' : '100');
      if (!animate) requestAnimationFrame(() => { bar.style.transition = ''; });
    }
    if (count) { if (animate) roll(count, today); else count.textContent = fa(today); }
    if (state && calm) {
      state.textContent = 'هشدار فعالی نیست؛ شبکه در وضعیت عادی است';
    } else if (state) {
      state.textContent = mine
        ? (animate ? `ممنونیم؛ شما یکی از ${fa(today)} همراه امروز هستید` : 'همراهی شما ثبت شد. ممنونیم')
        : (today > 0 ? 'اعلام کنید امروز مصرفتان را کم می‌کنید' : 'اولین همراه امروز باشید');
    }
  }

  function initSupport(scope, board) {
    const boxes = $$('[data-support]', scope);
    if (!boxes.length) return undefined;
    const token = () => $('meta[name="csrf-token"]')?.content || '';
    const onClick = async (e) => {
      const btn = e.target.closest('[data-support-btn]');
      if (!btn) return;
      const box = btn.closest('[data-support]');
      if (!box || box.dataset.busy) return;
      const slug = box.dataset.slug;
      if (!box.dataset.alert) { paintSupport(box, parseInt(box.dataset.today || '0', 10), false, false); return; }
      const alertId = box.dataset.alert;
      const before = parseInt(box.dataset.today || '0', 10);
      if (box.dataset.mine === '1') {
        const st = $('[data-f="supportState"]', box);
        if (st) st.textContent = 'برای این هشدار ثبت کردی، ممنون';
        return;
      }
      box.dataset.busy = '1';
      box.dataset.mine = '1';
      box.dataset.today = String(before + 1);
      paintSupport(box, before + 1, true, true);
      try {
        const body = new FormData();
        body.append('county', slug);
        body.append('alert', alertId);
        body.append('_token', token());
        const res = await fetch(P.base + '/api/support', {
          method: 'POST', body, credentials: 'same-origin',
          headers: { 'X-CSRF-Token': token(), Accept: 'application/json' },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.ok) throw new Error(data.error || 'error');
        if (data.inactive) {
          box.dataset.alert = '';
          box.dataset.mine = '0';
          box.dataset.today = String(data.today);
          $('[data-f="supportFor"]', box)?.classList.add('hide');
          paintSupport(box, data.today, false, false);
          if (board && board[slug]) { board[slug].alert = null; board[slug].mine = false; board[slug].today = data.today; }
          return;
        }
        box.dataset.today = String(data.today);
        const count = $('[data-roll]', box);
        setTimeout(() => {
          if (count && P.faDigits(String(data.today)) !== count.textContent.trim()) roll(count, data.today);
          const st = $('[data-f="supportState"]', box);
          if (st) st.textContent = `ممنون، تو هم یکی از ${fa(data.today)} نفر امروزی`;
        }, 480);
        const prov = $('[data-province-today]');
        if (prov && data.counted) {
          const n = parseInt(prov.dataset.n || '0', 10) + 1;
          prov.dataset.n = String(n);
          prov.textContent = P.faNumber(n);
        }
        if (board && board[slug]) { board[slug].today = data.today; board[slug].mine = true; }
      } catch (err) {
        box.dataset.mine = '0';
        box.dataset.today = String(before);
        paintSupport(box, before, false, true);
        P.toast(err.message && err.message !== 'error' ? err.message : 'ثبت نشد، دوباره امتحان کن', 'error');
      } finally {
        delete box.dataset.busy;
      }
    };
    scope.addEventListener('click', onClick);
    return () => scope.removeEventListener('click', onClick);
  }

  P.page((scope) => {
    drawRings(scope);
    const board = parseBoard(scope);
    const a = initPager(scope, board);
    const b = initSupport(scope, board);
    return () => { a?.(); b?.(); };
  });
})();
