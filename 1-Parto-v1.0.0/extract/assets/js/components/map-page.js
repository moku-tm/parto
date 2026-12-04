(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  P.component('map-page', (root) => {
    const sheet = root.querySelector('#county-sheet');
    let config = { alerts: '', counties: [] };
    try { config = JSON.parse(root.querySelector('[data-map-page]').textContent || '{}'); } catch (e) {}
    const bySlug = Object.fromEntries((config.counties || []).map((c) => [c.slug, c]));
    const toNumber = (s) => Number(String(s).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[^0-9.]/g, '')) || 0;

    const setRing = (wrap, pct, level) => {
      const svg = wrap && wrap.querySelector('svg');
      if (!svg) return;
      svg.dataset.level = level;
      const bar = svg.querySelector('.ring-bar');
      if (bar) bar.setAttribute('stroke-dashoffset', String(100 - Math.max(0, Math.min(100, pct))));
    };

    const open = (props) => {
      if (!sheet || !props) return;
      const set = (name, value) => sheet.querySelectorAll(`[data-f="${name}"]`).forEach((n) => { n.textContent = value; });
      ['name', 'ratio', 'word', 'gas', 'gasWord', 'temp', 'aqi', 'aqiWord', 'load', 'capacity'].forEach((k) => set(k, props[k] ?? ''));
      setRing(sheet.querySelector('[data-f="ringElec"]'), toNumber(props.ratio), props.level);
      setRing(sheet.querySelector('[data-f="ringGas"]'), toNumber(props.gas), props.level);
      const link = sheet.querySelector('[data-f="alertUrl"]');
      if (link) link.href = config.alerts + encodeURIComponent(props.slug);
      if (!sheet.open && typeof sheet.showModal === 'function') sheet.showModal();
    };

    const onCounty = (e) => open(e.detail);
    const onRow = (e) => {
      const row = e.target.closest('[data-county]');
      if (row) open(bySlug[row.dataset.county]);
    };
    root.addEventListener('parto:county', onCounty);
    root.addEventListener('click', onRow);
    return () => {
      root.removeEventListener('parto:county', onCounty);
      root.removeEventListener('click', onRow);
    };
  });
})();
