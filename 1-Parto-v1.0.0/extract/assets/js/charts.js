(function () {
  'use strict';

  const NS = 'http://www.w3.org/2000/svg';
  const el = (name, attrs = {}) => {
    const node = document.createElementNS(NS, name);
    Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, String(v)));
    return node;
  };
  let uid = 0;

  function greenBand(labels, load) {
    let best = null; let bestAvg = Infinity;
    for (let i = 0; i + 2 < load.length; i++) {
      if (labels[i] < 8 || labels[i] + 3 > 22) continue;
      if (labels[i + 1] !== (labels[i] + 1) % 24 || labels[i + 2] !== (labels[i] + 2) % 24) continue;
      const avg = (load[i] + load[i + 1] + load[i + 2]) / 3;
      if (avg < bestAvg) { bestAvg = avg; best = [i, i + 2]; }
    }
    return best;
  }

  function smooth(pts) {
    if (pts.length < 2) return '';
    let d = `M${pts[0][0]},${pts[0][1]}`;
    for (let i = 1; i < pts.length; i++) {
      const [x0, y0] = pts[i - 1];
      const [x1, y1] = pts[i];
      const cx = (x0 + x1) / 2;
      d += ` C${cx},${y0} ${cx},${y1} ${x1},${y1}`;
    }
    return d;
  }

  function loadArea(host, data, opts = {}) {
    const P = window.Parto || {};
    const faDigits = P.faDigits || String;
    const faNumber = P.faNumber || String;
    const w = Math.max(260, host.clientWidth);
    const h = Math.max(200, host.clientHeight);
    const padT = 16; const padB = 28; const padX = 8;
    const plotH = h - padT - padB;
    const n = data.load.length;
    const max = Math.max(...data.capacity, ...data.load) * 1.08 || 1;
    const min = Math.min(...data.load) * 0.82;
    const X = (i) => w - padX - (i / (n - 1)) * (w - padX * 2);
    const Y = (v) => padT + plotH - ((v - min) / (max - min)) * plotH;
    const id = 'g' + (++uid);

    const svg = el('svg', { viewBox: `0 0 ${w} ${h}`, width: w, height: h });
    const defs = el('defs');
    const grad = el('linearGradient', { id: id + 'f', x1: 0, y1: 0, x2: 0, y2: 1 });
    grad.appendChild(el('stop', { offset: '0%', class: 'fill-a' }));
    grad.appendChild(el('stop', { offset: '100%', class: 'fill-b' }));
    defs.appendChild(grad);
    const clip = el('clipPath', { id: id + 'c' });
    const clipRect = el('rect', { x: 0, y: 0, width: w, height: h, class: 'clip-rect' });
    clip.appendChild(clipRect);
    defs.appendChild(clip);
    svg.appendChild(defs);

    for (let g = 0; g <= 3; g++) {
      const y = Math.round(padT + (plotH * g) / 3) + 0.5;
      svg.appendChild(el('line', { x1: 0, x2: w, y1: y, y2: y, class: 'grid-line' }));
    }
    const band = greenBand(data.labels, data.load);
    if (band) {
      const xa = X(band[1]) - (w / n) / 2; const xb = X(band[0]) + (w / n) / 2;
      svg.appendChild(el('rect', { x: xa, y: padT, width: xb - xa, height: plotH, rx: 8, class: 'green-band' }));
      const t = el('text', { x: (xa + xb) / 2, y: padT + 14, 'text-anchor': 'middle', class: 'band-label' });
      t.textContent = 'ساعت سبز';
      svg.appendChild(t);
    }

    const plot = el('g', { 'clip-path': `url(#${id}c)` });
    const pts = data.load.map((v, i) => [X(i), Y(v)]);
    const line = smooth(pts);
    plot.appendChild(el('path', { d: `${line} L${X(n - 1)},${padT + plotH} L${X(0)},${padT + plotH} Z`, fill: `url(#${id}f)`, class: 'area' }));
    plot.appendChild(el('path', { d: line, class: 'load-line' }));
    const cap = data.capacity.map((v, i) => [X(i), Y(v)]);
    plot.appendChild(el('path', { d: smooth(cap), class: 'cap-line' }));
    svg.appendChild(plot);

    for (let i = 0; i < n; i += (n > 12 ? 3 : 1)) {
      const t = el('text', { x: X(i), y: h - 8, 'text-anchor': 'middle', class: 'axis' });
      t.textContent = faDigits(data.labels[i]);
      svg.appendChild(t);
    }

    const cross = el('g', { class: 'cross' });
    const vline = el('line', { y1: padT, y2: padT + plotH, class: 'cross-line' });
    const dot = el('circle', { r: 5, class: 'cross-dot' });
    const capDot = el('circle', { r: 4, class: 'cross-cap' });
    cross.append(vline, capDot, dot);
    svg.appendChild(cross);

    const tip = document.createElement('div');
    tip.className = 'chart-tip';
    tip.setAttribute('role', 'status');
    host.replaceChildren(svg, tip);

    const show = (i) => {
      const x = X(i);
      vline.setAttribute('x1', x); vline.setAttribute('x2', x);
      dot.setAttribute('cx', x); dot.setAttribute('cy', Y(data.load[i]));
      capDot.setAttribute('cx', x); capDot.setAttribute('cy', Y(data.capacity[i]));
      const pct = Math.round((data.load[i] / data.capacity[i]) * 100);
      tip.innerHTML = `<b>ساعت ${faDigits(String(data.labels[i]).padStart(2, '0'))}:۰۰</b>` +
        `<span>بار ${faNumber(data.load[i])} مگاوات</span><span>ظرفیت ${faNumber(data.capacity[i])}، ${faDigits(pct)}٪</span>`;
      const tw = tip.offsetWidth || 150;
      tip.style.transform = `translate(${Math.min(w - tw - 4, Math.max(4, x - tw / 2))}px, 0)`;
      host.classList.add('is-hover');
    };
    const hide = () => host.classList.remove('is-hover');
    const onMove = (e) => {
      const r = svg.getBoundingClientRect();
      const x = e.clientX - r.left;
      const i = Math.round(((w - padX - x) / (w - padX * 2)) * (n - 1));
      show(Math.max(0, Math.min(n - 1, i)));
    };
    svg.addEventListener('pointermove', onMove);
    svg.addEventListener('pointerdown', onMove);
    svg.addEventListener('pointerleave', hide);

    if (opts.animate && !(P.reduceMotion && P.reduceMotion()) && clipRect.animate) {
      clipRect.style.transformBox = 'fill-box';
      clipRect.style.transformOrigin = 'right center';
      clipRect.animate([{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], { duration: 1100, easing: 'cubic-bezier(.32,.72,0,1)', fill: 'both' });
    }
  }

  function scatter(host, data) {
    const P = window.Parto || {};
    const faNumber = P.faNumber || String;
    const pts = (data.points || []).filter((p) => Number.isFinite(p[0]) && Number.isFinite(p[1]));
    host.querySelectorAll('svg, .sc-tip').forEach((n) => n.remove());
    if (pts.length < 2) return;
    const w = Math.max(260, host.clientWidth);
    const h = Math.max(220, Math.min(420, Math.round(w * 0.55)));
    const padL = 56; const padR = 12; const padT = 12; const padB = 40;
    const xs = pts.map((p) => p[0]); const ys = pts.map((p) => p[1]);
    let x0 = Math.min(...xs); let x1 = Math.max(...xs);
    let y0 = Math.min(...ys); let y1 = Math.max(...ys);
    if (x1 - x0 < 1) { x0 -= 1; x1 += 1; }
    if (y1 - y0 < 1) { y0 -= 1; y1 += 1; }
    const mx = (x1 - x0) * 0.05; const my = (y1 - y0) * 0.08;
    x0 -= mx; x1 += mx; y0 -= my; y1 += my;
    const X = (v) => padL + ((v - x0) / (x1 - x0)) * (w - padL - padR);
    const Y = (v) => padT + (1 - (v - y0) / (y1 - y0)) * (h - padT - padB);
    const svg = el('svg', { viewBox: `0 0 ${w} ${h}`, width: w, height: h, 'aria-hidden': 'true', dir: 'ltr' });
    const ticks = (a, b) => [0, 1, 2, 3, 4].map((k) => a + ((b - a) * k) / 4);
    ticks(y0, y1).forEach((v) => {
      svg.appendChild(el('line', { class: 'sc-grid', x1: padL, x2: w - padR, y1: Y(v), y2: Y(v) }));
      const t = el('text', { class: 'sc-tick', x: padL - 6, y: Y(v) + 4, 'text-anchor': 'end' });
      t.textContent = faNumber(Math.round(v));
      svg.appendChild(t);
    });
    ticks(x0, x1).forEach((v) => {
      const t = el('text', { class: 'sc-tick', x: X(v), y: h - padB + 16, 'text-anchor': 'middle' });
      t.textContent = faNumber(Math.round(v * 10) / 10, 1);
      svg.appendChild(t);
    });
    const xl = el('text', { class: 'sc-axis', x: (padL + w - padR) / 2, y: h - 6, 'text-anchor': 'middle' });
    xl.textContent = data.x || '';
    svg.appendChild(xl);
    const yl = el('text', { class: 'sc-axis', x: 12, y: padT + 4, 'text-anchor': 'start' });
    yl.textContent = data.y || '';
    svg.appendChild(yl);
    const n = pts.length;
    const ax = xs.reduce((s, v) => s + v, 0) / n; const ay = ys.reduce((s, v) => s + v, 0) / n;
    let sxy = 0; let sxx = 0;
    pts.forEach(([a, b]) => { sxy += (a - ax) * (b - ay); sxx += (a - ax) * (a - ax); });
    if (sxx > 0) {
      const k = sxy / sxx; const c = ay - k * ax;
      const lo = Math.min(...xs); const hi = Math.max(...xs);
      svg.appendChild(el('line', { class: 'sc-fit', x1: X(lo), y1: Y(k * lo + c), x2: X(hi), y2: Y(k * hi + c) }));
    }
    const tip = document.createElement('div');
    tip.className = 'sc-tip';
    tip.hidden = true;
    pts.forEach((p) => {
      const dot = el('circle', { class: 'sc-dot', cx: X(p[0]), cy: Y(p[1]), r: 4 });
      dot.addEventListener('mouseenter', () => {
        tip.textContent = `${p[2] || ''}، ${faNumber(p[0], 1)}° و ${faNumber(p[1])} مگاوات`;
        tip.style.left = (X(p[0]) / w * 100) + '%';
        tip.style.top = (Y(p[1]) / h * 100) + '%';
        tip.hidden = false;
      });
      dot.addEventListener('mouseleave', () => { tip.hidden = true; });
      svg.appendChild(dot);
    });
    host.appendChild(svg);
    host.appendChild(tip);
  }

  window.PartoCharts = { loadArea, scatter };
})();
