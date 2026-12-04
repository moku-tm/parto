(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  const $ = (s, c = document) => c.querySelector(s);
  const fa = (n) => P.faDigits(String(n));
  const sprite = () => (document.querySelector('use[href*="icons.svg"]')?.getAttribute('href') || (P.base + '/assets/icons/icons.svg#')).split('#')[0];
  const icon = (id) => `<svg class="icon icon-md" aria-hidden="true" focusable="false"><use href="${sprite()}#${id}"></use></svg>`;
  const esc = (v) => String(v).replace(/[&<>"]/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch]));
  const LEVEL_WORD = { green: 'پایدار', yellow: 'احتیاط', orange: 'هشدار', red: 'بحرانی' };

  const temp = (t) => (t < 0 ? '−' : '') + P.faNumber(Math.abs(Math.round(t))) + '°';

  function strip(rows) {
    return rows.map((r) => {
      const has = r.temp !== null;
      return `<li class="hour fc-hour${has ? '' : ' is-empty'}"${r.level ? ` data-level="${esc(r.level)}"` : ''}>` +
        `<span class="hour-t">${esc(r.label)}</span>` +
        (r.icon ? icon(r.icon) : '<span class="fc-blank" aria-hidden="true">—</span>') +
        `<span class="hour-v num">${has ? temp(r.temp) : '—'}</span>` +
        `<span class="fc-dot"${r.level ? ` title="برق: ${esc(LEVEL_WORD[r.level] || '')}"` : ''} aria-hidden="true"></span>` +
        `<span class="sr-only">${has ? `${r.sky || ''}، دما ${temp(r.temp)}${r.level ? `، برق ${LEVEL_WORD[r.level]}` : ''}` : 'بی‌داده'}</span>` +
        '</li>';
    }).join('');
  }

  function path(points) {
    let d = '';
    let open = false;
    points.forEach((p) => {
      if (p === null) { open = false; return; }
      d += `${open ? 'L' : 'M'}${p[0].toFixed(1)} ${p[1].toFixed(1)}`;
      open = true;
    });
    return d;
  }

  function chart(rows, width) {
    const W = Math.max(280, Math.round(width || 600));
    const H = 170;
    const top = 28;
    const bottom = 40;
    const side = 16;
    const temps = rows.map((r) => r.temp).filter((v) => v !== null);
    const loads = rows.map((r) => r.ratio).filter((v) => v !== null);
    if (temps.length < 2) return '';
    const step = (W - side * 2) / (rows.length - 1);
    const x = (i) => W - side - i * step;
    const scale = (vals) => {
      let min = Math.min(...vals);
      let max = Math.max(...vals);
      if (max - min < 1) { max += 0.5; min -= 0.5; }
      return (v) => top + (H - top - bottom) * (1 - (v - min) / (max - min));
    };
    const ty = scale(temps);
    const ly = loads.length > 1 ? scale(loads) : null;
    const tPts = rows.map((r, i) => (r.temp === null ? null : [x(i), ty(r.temp)]));
    const lPts = ly ? rows.map((r, i) => (r.ratio === null ? null : [x(i), ly(r.ratio)])) : [];
    const hi = Math.max(...temps);
    const lo = Math.min(...temps);
    const iHi = rows.findIndex((r) => r.temp === hi);
    const iLo = rows.findIndex((r) => r.temp === lo);
    const ticks = rows.map((r, i) => (i % 6 === 0 ? `<text class="fc-tick" x="${x(i).toFixed(1)}" y="${H - 6}" text-anchor="middle">${i === 0 ? 'اکنون' : fa(String(r.hour).padStart(2, '0'))}</text>` : '')).join('');
    const mark = (i, v, cls, dy) => `<circle class="fc-pt" cx="${x(i).toFixed(1)}" cy="${ty(v).toFixed(1)}" r="3.5"/><text class="fc-mark ${cls}" x="${x(i).toFixed(1)}" y="${(ty(v) + dy).toFixed(1)}" text-anchor="middle">${temp(v)}</text>`;
    return `<svg class="fc-svg" viewBox="0 0 ${W} ${H}" role="img" aria-label="نمودار دما و بار برآوردی برق در ۲۴ ساعت آینده">` +
      `<line class="fc-base" x1="${side}" x2="${W - side}" y1="${H - bottom + 4}" y2="${H - bottom + 4}"/>` +
      (lPts.length ? `<path class="fc-load" d="${path(lPts)}"/>` : '') +
      `<path class="fc-temp" d="${path(tPts)}"/>` +
      mark(iHi, hi, 'is-hi', -10) + (iLo !== iHi ? mark(iLo, lo, 'is-lo', 20) : '') +
      ticks + '</svg>' +
      `<div class="fc-legend"><span class="fc-key is-temp">دما، °س</span>${lPts.length ? '<span class="fc-key is-load">بار برق، برآورد</span>' : ''}</div>`;
  }

  function lines(data) {
    const out = [];
    if (data.green) out.push(`<p class="fc-line"><span class="fc-ic" data-level="${esc(data.green.level)}">${icon('ti-leaf')}</span><span>بهترین زمان برای کارهای پرمصرف: از <b class="num">${esc(data.green.from_text)}</b> تا <b class="num">${esc(data.green.to_text)}</b></span><span class="m-tag">برآورد</span></p>`);
    if (data.peak) out.push(`<p class="fc-line"><span class="fc-ic" data-level="${esc(data.peak.level)}">${icon('ti-bolt')}</span><span>اوج احتمالی فشار شبکه: ساعت <b class="num">${esc(data.peak.text)}</b></span><span class="m-tag">برآورد</span></p>`);
    return out.join('');
  }

  function source(data) {
    const s = data.sources || {};
    const bits = [];
    if (s.temp) bits.push(`دما: ${s.temp.name}${s.temp.at ? `، ${s.temp.at}` : ''}`);
    if (s.aqi) bits.push(`هوا: ${s.aqi.name}${s.aqi.at ? `، ${s.aqi.at}` : ''}`);
    bits.push('بار برق: برآورد با مدل شبیه‌ساز');
    return bits.join(' • ');
  }

  function render(box, data) {
    const f = (k) => $(`[data-fc="${k}"]`, box);
    const empty = !data || !data.ok || data.empty;
    f('empty').hidden = !empty;
    f('hours').hidden = empty;
    f('chart').hidden = empty;
    f('lines').hidden = empty;
    f('src').hidden = empty;
    if (empty) return;
    f('hours').innerHTML = strip(data.hours);
    f('hours').scrollTo({ left: 0 });
    f('chart').innerHTML = chart(data.hours, f('chart').clientWidth);
    f('lines').innerHTML = lines(data);
    f('src').textContent = source(data);
  }

  const cache = new Map();

  async function load(box, slug) {
    box.dataset.slug = slug;
    if (cache.has(slug)) { render(box, cache.get(slug)); return; }
    box.classList.add('is-loading');
    try {
      const res = await fetch(P.base + '/api/forecast/' + encodeURIComponent(slug), { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const data = await res.json().catch(() => null);
      if (box.dataset.slug !== slug) return;
      if (res.ok && data) cache.set(slug, data);
      render(box, res.ok ? data : null);
    } catch (e) {
      if (box.dataset.slug === slug) render(box, null);
    } finally {
      box.classList.remove('is-loading');
    }
  }

  P.page((scope) => {
    const box = $('[data-forecast]', scope);
    if (!box) return undefined;
    let initial = null;
    try { initial = JSON.parse($('[data-forecast-data]', box)?.textContent || 'null'); } catch (e) { initial = null; }
    if (initial && initial.slug) cache.set(initial.slug, initial);
    render(box, initial);
    const host = box.closest('[data-modules]');
    if (!host) return undefined;
    const mo = new MutationObserver(() => {
      const slug = host.dataset.slug;
      if (slug && slug !== box.dataset.slug) load(box, slug);
    });
    mo.observe(host, { attributes: true, attributeFilter: ['data-slug'] });
    return () => mo.disconnect();
  });
})();
