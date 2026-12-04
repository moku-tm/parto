(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;
  const NS = 'http://www.w3.org/2000/svg';
  const INTERVAL = 30000;
  const $ = (s, c = document) => c.querySelector(s);
  const fa = (v) => P.faDigits(String(v));
  const num = (n, d = 0) => P.faNumber(n, d);
  const svg = (name, attrs = {}) => {
    const node = document.createElementNS(NS, name);
    Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, String(v)));
    return node;
  };
  const SERIES = [
    ['views', 'بازدید', 'live-bar-views'],
    ['support', 'من همراهم', 'live-bar-support'],
    ['surveys', 'نظرسنجی', 'live-bar-surveys'],
  ];

  function countTo(el, to, dec = 0) {
    if (!el) return;
    const from = parseFloat(el.dataset.countLive || '0') || 0;
    el.dataset.countLive = String(to);
    if (to <= from || P.reduceMotion()) { el.textContent = num(to, dec); return; }
    el.classList.remove('is-up');
    void el.offsetWidth;
    el.classList.add('is-up');
    const start = performance.now();
    const tick = (now) => {
      const p = Math.min(1, (now - start) / 900);
      el.textContent = num(from + (to - from) * (1 - Math.pow(1 - p, 3)), dec);
      if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  }

  function drawChart(host, hours) {
    if (!host || !Array.isArray(hours)) return;
    const w = Math.max(300, host.clientWidth);
    const h = Math.max(240, host.clientHeight);
    const labelW = 86;
    const axisH = 24;
    const band = (h - axisH) / SERIES.length;
    const plotW = w - labelW;
    const slot = plotW / hours.length;
    const bw = Math.max(3, slot * 0.62);
    const root = svg('svg', { viewBox: `0 0 ${w} ${h}`, width: w, height: h, 'aria-hidden': 'true' });

    SERIES.forEach(([key, label, cls], r) => {
      const top = r * band;
      const max = Math.max(1, ...hours.map((x) => x[key] || 0));
      const inner = band - 26;
      root.appendChild(svg('line', { class: 'grid-line', x1: 0, x2: plotW, y1: top + band - 4, y2: top + band - 4 }));
      const name = svg('text', { class: 'live-axis-name', x: w - 4, y: top + 18, 'text-anchor': 'end' });
      name.textContent = label;
      root.appendChild(name);
      const peak = svg('text', { class: 'axis', x: w - 4, y: top + 36, 'text-anchor': 'end' });
      peak.textContent = 'بیشینه ' + num(max === 1 && !hours.some((x) => x[key]) ? 0 : max);
      root.appendChild(peak);
      hours.forEach((hr, i) => {
        const v = hr[key] || 0;
        const bh = v > 0 ? Math.max(3, (v / max) * inner) : 0;
        const x = plotW - (i + 1) * slot + (slot - bw) / 2;
        const rect = svg('rect', { class: cls, x, y: top + band - 4 - bh, width: bw, height: Math.max(0, bh), rx: 2 });
        const tip = svg('title');
        tip.textContent = `${fa(String(hr.h).padStart(2, '0') + ':00')}، ${label}: ${num(v)}`;
        rect.appendChild(tip);
        root.appendChild(rect);
      });
    });

    hours.forEach((hr, i) => {
      if (i % 3 !== 2 && i !== hours.length - 1) return;
      const t = svg('text', { class: 'axis', x: plotW - (i + 0.5) * slot, y: h - 6, 'text-anchor': 'middle' });
      t.textContent = i === hours.length - 1 ? 'اکنون' : fa(hr.h);
      root.appendChild(t);
    });
    host.replaceChildren(root);
  }

  function render(box, data, animate) {
    const l = (k) => $(`[data-l="${k}"]`, box);
    const text = (k, v) => { const n = l(k); if (n) n.textContent = v; };
    Object.entries(data.cards || {}).forEach(([key, c]) => {
      const card = $(`[data-card="${key}"]`, box);
      if (!card) return;
      const big = $('.live-num', card);
      if (animate) countTo(big, c.value); else { big.textContent = num(c.value); big.dataset.countLive = String(c.value); }
      $('[data-l="goal"]', card).textContent = num(c.goal);
      $('[data-l="pct"]', card).textContent = fa(c.pct) + '٪';
      const bar = $('.live-bar', card);
      bar.setAttribute('aria-valuenow', String(c.pct));
      $('i', bar).style.width = c.pct + '%';
      card.classList.toggle('is-done', c.pct >= 100);
      $('[data-l="sub"]', card).textContent = key === 'visitors'
        ? `امروز ${num(c.today)} نفر، ${num(c.accounts)} حساب ثبت‌شده`
        : `امروز ${num(c.today)}`;
    });

    const a = data.alert;
    const ab = l('alertBox');
    if (ab) {
      ab.classList.toggle('is-calm', !a);
      ab.setAttribute('data-level', a ? a.level : 'green');
    }
    l('alertOn')?.classList.toggle('hide', !a);
    l('alertOff')?.classList.toggle('hide', !!a);
    if (a) {
      const chip = l('alertLevel');
      if (chip) { chip.textContent = a.levelLabel; chip.setAttribute('data-level', a.level); }
      text('alertTitle', a.title);
      text('alertWhere', a.where + (a.until ? '، تا ' + a.until : ''));
      const ac = l('alertClicks');
      if (animate) countTo(ac, a.clicks); else if (ac) { ac.textContent = num(a.clicks); ac.dataset.countLive = String(a.clicks); }
    }

    const s = data.saving || { value: fa(0), unit: 'وات', people: 0 };
    const sv = l('saving');
    if (sv) {
      sv.textContent = s.value;
      const unit = document.createElement('small');
      unit.textContent = s.unit;
      sv.appendChild(unit);
    }
    text('savingPeople', num(s.people));

    const list = l('counties');
    if (list) {
      list.innerHTML = '';
      (data.counties || []).forEach((row, i) => {
        const li = document.createElement('li');
        const rank = document.createElement('span'); rank.className = 'live-rank num'; rank.textContent = fa(i + 1);
        const name = document.createElement('span'); name.className = 'grow'; name.textContent = row.name;
        const n = document.createElement('b'); n.className = 'num'; n.textContent = num(row.n);
        li.append(rank, name, n);
        list.appendChild(li);
      });
    }
    l('countiesEmpty')?.classList.toggle('hide', (data.counties || []).length > 0);

    if (data.updated) { text('updated.jalali', data.updated.jalali); text('updated.miladi', data.updated.miladi); }
    box.liveData = data;
    drawChart(l('chart'), data.hours);
  }

  P.page((scope) => {
    const box = $('[data-live]', scope);
    const raw = $('#live-data', scope);
    if (!box || !raw) return undefined;
    try { render(box, JSON.parse(raw.textContent || '{}'), false); } catch (e) {}

    let timer = 0;
    let ctrl = null;
    const load = async () => {
      if (document.hidden) return;
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      try {
        const res = await fetch(box.dataset.url, { signal: ctrl.signal, cache: 'no-store', credentials: 'same-origin', headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (res.ok && data.ok) { render(box, data, true); box.classList.remove('is-offline'); }
      } catch (err) {
        if (err.name !== 'AbortError') box.classList.add('is-offline');
      }
    };
    const start = () => { clearInterval(timer); timer = setInterval(load, INTERVAL); };
    const stop = () => { clearInterval(timer); timer = 0; if (ctrl) ctrl.abort(); };
    const onVisibility = () => { if (document.hidden) stop(); else { load(); start(); } };
    document.addEventListener('visibilitychange', onVisibility);
    if (!document.hidden) start();

    let rt = 0;
    const onResize = () => { clearTimeout(rt); rt = setTimeout(() => drawChart($('[data-l="chart"]', box), box.liveData?.hours), 120); };
    window.addEventListener('resize', onResize);

    return () => {
      stop();
      clearTimeout(rt);
      document.removeEventListener('visibilitychange', onVisibility);
      window.removeEventListener('resize', onResize);
    };
  });
})();
