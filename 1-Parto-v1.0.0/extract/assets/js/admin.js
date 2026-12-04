(function () {
  'use strict';

  const $ = (s, ctx = document) => ctx.querySelector(s);
  const $$ = (s, ctx = document) => Array.from(ctx.querySelectorAll(s));

  document.addEventListener('DOMContentLoaded', () => {
    initTopOffset();
  });

  window.Parto.page((scope) => {
    $$('select[data-nav-select]', scope).forEach((sel) => {
      sel.addEventListener('change', () => {
        const form = sel.form;
        if (!form) return;
        const params = new URLSearchParams();
        $$('select, input[type="hidden"]', form).forEach((f) => {
          if (!f.name || f.name === '_token') return;
          if (f !== sel && sel.name === 'p' && f.name !== 'p') return;
          params.set(f.name, f.value);
        });
        const url = form.getAttribute('action') + '?' + params.toString();
        if (window.Parto.navigate) window.Parto.navigate(url); else window.location.href = url;
      });
    });
    const host = $('[data-scatter]', scope);
    if (!host || !window.PartoCharts || !window.PartoCharts.scatter) return undefined;
    let data = {};
    try { data = JSON.parse($('[data-scatter-data]', host)?.textContent || '{}'); } catch (e) { return undefined; }
    const draw = () => window.PartoCharts.scatter(host, data);
    draw();
    let t;
    const onResize = () => { clearTimeout(t); t = setTimeout(draw, 120); };
    window.addEventListener('resize', onResize);
    return () => window.removeEventListener('resize', onResize);
  });

  window.Parto.page((scope) => {
    const raw = $('#dash-data', scope);
    if (!raw) return undefined;
    const data = JSON.parse(raw.textContent || '{}');
    const stopChart = initChart(data);
    initOps(data);
    return stopChart;
  });

  function initTopOffset() {
    const top = $('.a-top');
    const frame = $('.admin-frame');
    if (!top || !frame) return;
    const set = () => {
      const r = top.getBoundingClientRect();
      const mb = parseFloat(getComputedStyle(top).marginBottom) || 0;
      const h = Math.round(r.bottom + window.scrollY + mb);
      document.documentElement.style.setProperty('--a-top-h', h + 'px');
    };
    set();
    if (window.ResizeObserver) new ResizeObserver(set).observe(top);
    window.addEventListener('resize', set);
    document.fonts?.ready?.then(set);
  }

  function initChart(data) {
    const host = $('#load-chart');
    if (!host || !window.PartoCharts || !data.series) return undefined;
    let first = true;
    const draw = () => { window.PartoCharts.loadArea(host, data.series, { animate: first }); first = false; };
    draw();
    let t;
    const onResize = () => { clearTimeout(t); t = setTimeout(draw, 120); };
    window.addEventListener('resize', onResize);
    return () => window.removeEventListener('resize', onResize);
  }

  function initOps(data) {
    const { faNumber, faDigits } = window.Parto;
    const counties = Object.fromEntries((data.counties || []).map((c) => [c.slug, c]));
    const rows = $$('#ops-list .ops-row');
    const title = $('#ops-title');
    const list = $('#ops-list');
    const drafts = $('#ops-drafts');
    const empty = $('#ops-empty');
    let tab = 'all';

    const filters = { county: '', level: '', from: '', to: '', q: '' };
    const titles = { all: 'همهٔ استان‌ها', active: 'استان‌های درگیر', draft: 'هشدارهای پیش‌نویس' };

    function apply() {
      let visible = 0;
      rows.forEach((row) => {
        const c = counties[row.dataset.slug];
        const ok =
          (tab !== 'active' || c.level !== 'green') &&
          (!filters.county || c.slug === filters.county) &&
          (!filters.level || c.level === filters.level) &&
          (!filters.q || c.name.includes(filters.q.trim()));
        row.classList.toggle('hide', !ok);
        if (ok) visible++;
      });
      empty?.classList.toggle('hide', visible > 0);
      list.classList.toggle('hide', tab === 'draft');
      drafts?.classList.toggle('hide', tab !== 'draft');
      if (title) title.textContent = titles[tab];

      const active = Object.values(filters).filter((v) => v.trim() !== '').length;
      const counter = $('#filter-count');
      if (counter) counter.textContent = faDigits(active);
    }

    $$('[data-filter]').forEach((input) => {
      input.addEventListener('input', () => {
        filters[input.dataset.filter] = input.value;
        apply();
      });
    });

    $$('#ops [data-tab]').forEach((btn) => {
      btn.addEventListener('click', () => {
        tab = btn.dataset.tab;
        $$('#ops [data-tab]').forEach((b) => {
          b.classList.toggle('is-active', b === btn);
          b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
        });
        document.dispatchEvent(new CustomEvent('parto:tab'));
        apply();
      });
    });

    rows.forEach((row) => {
      row.addEventListener('click', () => {
        rows.forEach((r) => {
          r.classList.toggle('is-selected', r === row);
          r.setAttribute('aria-pressed', r === row ? 'true' : 'false');
        });
        showDetail(counties[row.dataset.slug]);
      });
    });

    function showDetail(c) {
      const box = $('#ops-detail');
      if (!box || !c) return;
      if (!window.Parto.reduceMotion()) {
        box.classList.add('is-out');
        setTimeout(() => { fill(box, c); box.classList.remove('is-out'); }, 180);
      } else fill(box, c);
      const sheet = $('#send-sheet');
      if (sheet) {
        $$('[data-f="name"]', sheet).forEach((n) => { n.textContent = c.name; });
        $('[data-f="url"]', sheet)?.setAttribute('href', c.url);
        $('.send-preview', sheet)?.setAttribute('data-level', c.level);
      }
    }

    function fill(box, c) {
      const set = (f, text) => { const n = $(`[data-f="${f}"]`, box); if (n) n.textContent = text; };
      set('name', c.name);
      set('population', faNumber(c.population));
      set('load', faNumber(c.load));
      set('gas', faNumber(c.gas, 1));
      set('temp', faNumber(c.temp, 1) + '°');
      set('capacity', faNumber(c.capacity));
      set('reserve', faNumber(c.capacity - c.load));
      set('ratio', faNumber(c.ratio, 1) + '٪');
      const lv = $('[data-f="level"]', box);
      if (lv) { lv.textContent = c.levelLabel; lv.setAttribute('data-level', c.level); }
    }

    apply();
  }
})();
