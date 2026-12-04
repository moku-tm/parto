(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;
  const NS = 'http://www.w3.org/2000/svg';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const fa = (v) => P.faDigits(String(v));
  const faHour = (h) => fa(String(h % 24).padStart(2, '0') + ':00');
  const svg = (name, attrs = {}) => {
    const node = document.createElementNS(NS, name);
    Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, String(v)));
    return node;
  };
  const signed = (n) => (n > 0 ? '+' : n < 0 ? '−' : '') + fa(Math.abs(n));

  function niceMax(v) {
    if (v <= 0) return 1;
    const p = Math.pow(10, Math.floor(Math.log10(v)));
    const n = v / p;
    const step = n <= 1 ? 1 : n <= 2 ? 2 : n <= 2.5 ? 2.5 : n <= 5 ? 5 : 10;
    return step * p;
  }

  function drawChart(host, data) {
    if (!host || !data || !data.hours) return;
    const w = Math.max(300, host.clientWidth);
    const h = Math.max(220, host.clientHeight);
    const padTop = 14;
    const padBottom = 26;
    const padSide = 52;
    const plotW = w - padSide - 8;
    const plotH = h - padTop - padBottom;
    const max = niceMax(Math.max(data.capacity || 0, ...data.hours.map((x) => Math.max(x.before, x.after))) * 1.04);
    const y = (v) => padTop + plotH - (v / max) * plotH;
    const slot = plotW / 24;
    const x = (i) => 8 + plotW - (i + 1) * slot;
    const root = svg('svg', { viewBox: `0 0 ${w} ${h}`, width: w, height: h, 'aria-hidden': 'true' });

    for (let k = 0; k <= 4; k++) {
      const v = (max / 4) * k;
      root.appendChild(svg('line', { class: 'grid-line', x1: 8, x2: 8 + plotW, y1: y(v), y2: y(v) }));
      const t = svg('text', { class: 'axis', x: w - 4, y: y(v) + 4, 'text-anchor': 'end' });
      t.textContent = P.faNumber(Math.round(v));
      root.appendChild(t);
    }

    data.hours.forEach((hr, i) => {
      const g = svg('g', { class: 'sim-col' + (hr.h === data.hour ? ' is-now' : '') });
      const bw = Math.max(3, slot * 0.34);
      const cx = x(i) + slot / 2;
      if (hr.h === data.hour) {
        g.appendChild(svg('rect', { class: 'sim-now', x: x(i) + 1, y: padTop, width: slot - 2, height: plotH, rx: 6 }));
      }
      g.appendChild(svg('rect', { class: 'sim-bar-before', x: cx - bw - 1, y: y(hr.before), width: bw, height: Math.max(1, y(0) - y(hr.before)), rx: 2 }));
      g.appendChild(svg('rect', { class: 'sim-bar-after', 'data-level': hr.level, x: cx + 1, y: y(hr.after), width: bw, height: Math.max(1, y(0) - y(hr.after)), rx: 2 }));
      const tip = svg('title');
      tip.textContent = `${faHour(hr.h)}، قبل ${P.faNumber(hr.before)} و بعد ${P.faNumber(hr.after)} مگاوات`;
      g.appendChild(tip);
      if (hr.h % 3 === 0) {
        const t = svg('text', { class: 'axis', x: cx, y: h - 6, 'text-anchor': 'middle' });
        t.textContent = fa(hr.h);
        g.appendChild(t);
      }
      root.appendChild(g);
    });

    if (data.capacity) {
      root.appendChild(svg('line', { class: 'cap-line', x1: 8, x2: 8 + plotW, y1: y(data.capacity), y2: y(data.capacity) }));
    }
    host.replaceChildren(root);
  }

  function render(box, data) {
    ['before', 'after'].forEach((side) => {
      const card = $(`[data-side="${side}"]`, box);
      const d = data[side];
      if (!card || !d) return;
      $('[data-f="load"]', card).textContent = P.faNumber(d.load);
      $('[data-f="ratio"]', card).textContent = P.faNumber(d.ratio, 1) + '٪';
      $('[data-f="gas"]', card).textContent = P.faNumber(d.gas, 1);
      const chip = $('[data-f="level"]', card);
      chip.textContent = d.levelLabel;
      chip.setAttribute('data-level', d.level);
    });
    const verdict = $('[data-f="verdict"]', box);
    if (verdict) {
      verdict.setAttribute('data-level', data.level);
      $('[data-f="levelLabel"]', verdict).textContent = data.levelLabel;
      $('[data-f="sentence"]', verdict).textContent = data.sentence;
      $('[data-f="scope"]', verdict).textContent = data.scope.name;
      $('[data-f="hour"]', verdict).textContent = faHour(data.hour);
      $('[data-f="alertUrl"]', verdict).setAttribute('href', data.alertUrl);
    }
    box.simData = data;
    drawChart($('[data-f="chart"]', box), data);
  }

  function outputs(form) {
    const delta = parseInt(form.elements.delta.value, 10) || 0;
    const part = parseInt(form.elements.participation.value, 10) || 0;
    const od = $('[data-out="delta"]', form);
    const op = $('[data-out="participation"]', form);
    if (od) od.textContent = '\u2066' + signed(delta) + '\u2069 درجه';
    if (op) op.textContent = fa(part) + '٪';
  }

  P.page((scope) => {
    const box = $('[data-simulator]', scope);
    const raw = $('#sim-data', scope);
    if (!box || !raw) return undefined;
    const form = $('[data-sim-form]', box);
    let data = null;
    try { data = JSON.parse(raw.textContent || 'null'); } catch (e) { data = null; }
    if (data) render(box, data);
    outputs(form);

    let timer = 0;
    let ctrl = null;
    const run = async () => {
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      const mine = ctrl;
      box.classList.add('is-busy');
      const token = $('meta[name="csrf-token"]')?.content || '';
      const body = new FormData(form);
      if (!body.get('_token')) body.set('_token', token);
      try {
        const res = await fetch(box.dataset.url, {
          method: 'POST', body, signal: mine.signal, credentials: 'same-origin',
          headers: { 'X-CSRF-Token': token, Accept: 'application/json' },
        });
        const out = await res.json().catch(() => ({}));
        if (!res.ok || !out.ok) throw new Error(out.error || 'error');
        render(box, out);
      } catch (err) {
        if (err.name !== 'AbortError') P.toast(err.message && err.message !== 'error' ? err.message : 'اجرای سناریو ممکن نشد', 'error');
      } finally {
        if (ctrl === mine) { box.classList.remove('is-busy'); ctrl = null; }
      }
    };
    const onChange = () => { outputs(form); clearTimeout(timer); timer = setTimeout(run, 160); };
    const onSubmit = (e) => { e.preventDefault(); onChange(); };
    form.addEventListener('input', onChange);
    form.addEventListener('change', onChange);
    form.addEventListener('submit', onSubmit);

    let rt = 0;
    const onResize = () => { clearTimeout(rt); rt = setTimeout(() => drawChart($('[data-f="chart"]', box), box.simData), 120); };
    window.addEventListener('resize', onResize);
    const onTheme = () => drawChart($('[data-f="chart"]', box), box.simData);
    document.addEventListener('parto:theme', onTheme);

    return () => {
      clearTimeout(timer);
      clearTimeout(rt);
      if (ctrl) ctrl.abort();
      form.removeEventListener('input', onChange);
      form.removeEventListener('change', onChange);
      form.removeEventListener('submit', onSubmit);
      window.removeEventListener('resize', onResize);
      document.removeEventListener('parto:theme', onTheme);
    };
  });

  P.page((scope) => {
    const forms = $$('form[data-confirm]', scope);
    const onSubmit = (e) => {
      if (!window.confirm(e.currentTarget.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
    };
    forms.forEach((f) => f.addEventListener('submit', onSubmit));
    return () => forms.forEach((f) => f.removeEventListener('submit', onSubmit));
  });
})();
