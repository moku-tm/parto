(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  const W = 1080;
  const H = 1920;
  const FONT = 'Dastkhat Round';
  const LEVELS = { green: '--lv-green', yellow: '--lv-yellow', orange: '--lv-orange', red: '--lv-red' };

  const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

  const palette = (level) => ({
    top: css('--brand-navy'),
    mid: css('--navy2'),
    bottom: css('--brand-dark'),
    glow: css('--brand-blue'),
    soft: css('--pink'),
    accent: css(LEVELS[level] || '--lv-green'),
    text: css('--on-sky'),
  });

  const fa = (n) => P.faNumber(Number(n) || 0);

  const loadFonts = async () => {
    if (!document.fonts || !document.fonts.load) return;
    await Promise.all(['300', '400', '700', '800'].map((w) => document.fonts.load(`${w} 64px ${FONT}`, 'پرتو ۱۲۳')));
    await document.fonts.ready;
  };

  const font = (weight, size) => `${weight} ${size}px ${FONT}, Tahoma, sans-serif`;

  const roundRect = (ctx, x, y, w, h, r) => {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  };

  const write = (ctx, text, x, y, opts) => {
    ctx.save();
    ctx.direction = opts.dir || 'rtl';
    ctx.textAlign = opts.align || 'center';
    ctx.textBaseline = 'alphabetic';
    ctx.font = font(opts.weight || 400, opts.size || 40);
    ctx.fillStyle = opts.color || css('--on-sky');
    ctx.globalAlpha = opts.alpha == null ? 1 : opts.alpha;
    if (opts.max) {
      let size = opts.size || 40;
      while (size > 20 && ctx.measureText(text).width > opts.max) {
        size -= 4;
        ctx.font = font(opts.weight || 400, size);
      }
    }
    ctx.fillText(text, x, y);
    ctx.restore();
  };

  const hero = (d) => {
    if (d.streak > 1) return { value: fa(d.streak), label: 'روز پشت‌سرهم همراهی' };
    if (d.rank) return { value: fa(d.rank), label: `نفرِ امروزِ ${d.province}` };
    return { value: fa(d.total), label: 'بار همراهی تا امروز' };
  };

  const draw = (d) => {
    const c = palette(d.level);
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');

    const bg = ctx.createLinearGradient(0, 0, W * 0.35, H);
    bg.addColorStop(0, c.top);
    bg.addColorStop(0.55, c.mid);
    bg.addColorStop(1, c.bottom);
    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, W, H);

    const glow = ctx.createRadialGradient(W * 0.82, H * 0.12, 0, W * 0.82, H * 0.12, W * 0.9);
    glow.addColorStop(0, c.glow);
    glow.addColorStop(1, 'rgba(0,0,0,0)');
    ctx.globalAlpha = 0.45;
    ctx.fillStyle = glow;
    ctx.fillRect(0, 0, W, H);

    const ring = ctx.createRadialGradient(W / 2, 830, 0, W / 2, 830, 520);
    ring.addColorStop(0, c.accent);
    ring.addColorStop(1, 'rgba(0,0,0,0)');
    ctx.globalAlpha = 0.28;
    ctx.fillStyle = ring;
    ctx.fillRect(0, 300, W, 1100);
    ctx.globalAlpha = 1;

    ctx.font = font(700, 60);
    const bw = ctx.measureText('پرتو').width;
    ctx.fillStyle = c.accent;
    ctx.beginPath();
    ctx.arc(W / 2 + bw / 2 + 10, 284, 12, 0, Math.PI * 2);
    ctx.fill();
    write(ctx, 'پرتو', W / 2 - 14, 304, { weight: 700, size: 60, color: c.text });

    write(ctx, 'من همراهم', W / 2, 470, { weight: 800, size: 168, color: c.text, max: W - 160 });
    write(ctx, `استان ${d.province}`, W / 2, 580, { weight: 400, size: 64, color: c.text, alpha: 0.9, max: W - 200 });

    ctx.save();
    ctx.font = font(700, 36);
    const chip = `وضعیت شبکه: ${d.levelWord}`;
    const cw = ctx.measureText(chip).width + 96;
    roundRect(ctx, (W - cw) / 2, 618, cw, 64, 32);
    ctx.fillStyle = 'rgba(255,255,255,0.12)';
    ctx.fill();
    ctx.fillStyle = c.accent;
    ctx.beginPath();
    ctx.arc((W + cw) / 2 - 36, 650, 10, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
    write(ctx, chip, W / 2 - 12, 663, { weight: 700, size: 36, color: c.text });

    const h = hero(d);
    write(ctx, h.value, W / 2, 1010, { weight: 800, size: 340, color: c.accent, max: W - 140 });
    write(ctx, h.label, W / 2, 1100, { weight: 700, size: 56, color: c.text, max: W - 160 });

    const boxY = 1160;
    const boxW = 440;
    const boxH = 200;
    const gap = 40;
    const right = W / 2 + gap / 2;
    const left = W / 2 - gap / 2 - boxW;
    [[right, fa(d.countryToday), 'همراه امروز در کل کشور', null], [left, `${d.saving.value} ${d.saving.unit}`, 'کاهش بار سهم من', 'برآورد']].forEach(([x, value, label, tag]) => {
      roundRect(ctx, x, boxY, boxW, boxH, 36);
      ctx.fillStyle = 'rgba(255,255,255,0.1)';
      ctx.fill();
      ctx.strokeStyle = 'rgba(255,255,255,0.16)';
      ctx.lineWidth = 2;
      ctx.stroke();
      write(ctx, value, x + boxW / 2, boxY + 100, { weight: 700, size: 72, color: c.text, max: boxW - 48 });
      write(ctx, label, x + boxW / 2, boxY + 158, { weight: 400, size: 34, color: c.text, alpha: 0.82, max: boxW - 48 });
      if (tag) {
        ctx.save();
        ctx.font = font(700, 26);
        const tw = ctx.measureText(tag).width + 36;
        roundRect(ctx, x + boxW - tw - 20, boxY - 20, tw, 44, 22);
        ctx.fillStyle = c.soft;
        ctx.fill();
        ctx.restore();
        write(ctx, tag, x + boxW - 20 - tw / 2, boxY + 11, { weight: 700, size: 26, color: c.top });
      }
    });

    write(ctx, `${d.date.jalali}  •  ${d.date.miladi}`, W / 2, 1450, { weight: 400, size: 38, color: c.text, alpha: 0.78, max: W - 160 });

    ctx.strokeStyle = 'rgba(255,255,255,0.18)';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(W / 2 - 160, 1490);
    ctx.lineTo(W / 2 + 160, 1490);
    ctx.stroke();

    write(ctx, 'تو هم همراه شو', W / 2, 1556, { weight: 800, size: 60, color: c.text });
    write(ctx, d.site, W / 2, 1614, { weight: 400, size: 40, color: c.soft, dir: 'ltr' });

    return canvas;
  };

  const toBlob = (canvas) => new Promise((resolve, reject) => {
    canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('blob'))), 'image/png');
  });

  const sprite = () => {
    const use = document.querySelector('svg.icon use');
    const href = use ? (use.getAttribute('href') || '') : '';
    return href.split('#')[0];
  };

  const icon = (id) => `<svg class="icon icon-sm" aria-hidden="true" focusable="false"><use href="${sprite()}#${id}"></use></svg>`;

  let dialog = null;
  let current = null;

  const modal = () => {
    if (dialog && document.body.contains(dialog)) return dialog;
    dialog = document.createElement('dialog');
    dialog.className = 'modal impact-modal';
    dialog.setAttribute('aria-labelledby', 'impact-title');
    dialog.innerHTML = `
      <div class="modal-head"><h3 id="impact-title">کارت اثر من</h3><button class="btn-icon" type="button" data-close-modal aria-label="بستن">${icon('ti-x')}</button></div>
      <div class="impact-frame"><img class="impact-img" alt="پیش‌نمایش کارت اثر من" hidden><p class="impact-wait muted">در حال ساخت کارت…</p></div>
      <div class="impact-actions">
        <button class="btn btn-primary" type="button" data-impact-share hidden>${icon('ti-share')}اشتراک‌گذاری</button>
        <button class="btn btn-ghost" type="button" data-impact-save disabled>${icon('ti-download')}ذخیره</button>
      </div>`;
    document.body.appendChild(dialog);
    dialog.addEventListener('close', () => {
      if (current && current.url) URL.revokeObjectURL(current.url);
      current = null;
    });
    dialog.addEventListener('click', onModalClick);
    return dialog;
  };

  const fileName = () => 'parto-' + new Date().toISOString().slice(0, 10) + '.png';

  async function onModalClick(e) {
    if (!current) return;
    if (e.target.closest('[data-impact-save]')) {
      const a = document.createElement('a');
      a.href = current.url;
      a.download = current.file.name;
      document.body.appendChild(a);
      a.click();
      a.remove();
      return;
    }
    if (e.target.closest('[data-impact-share]')) {
      try {
        await navigator.share({ files: [current.file], title: 'من همراهم', text: `من همراهم. تو هم همراه شو: https://${current.site}` });
      } catch (err) {
        if (err && err.name !== 'AbortError') P.toast('اشتراک‌گذاری ممکن نشد؛ کارت رو ذخیره کن', 'warning');
      }
    }
  }

  const open = async (trigger) => {
    if (trigger.dataset.busy) return;
    trigger.dataset.busy = '1';
    try {
      const res = await fetch(P.base + '/api/impact', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.ok) throw new Error('error');
      if (!data.ready) { P.toast(data.message || 'هنوز کارتی برای ساخت نیست', 'info'); return; }
      const dlg = modal();
      const img = dlg.querySelector('.impact-img');
      const wait = dlg.querySelector('.impact-wait');
      const share = dlg.querySelector('[data-impact-share]');
      const save = dlg.querySelector('[data-impact-save]');
      img.hidden = true;
      wait.hidden = false;
      share.hidden = true;
      save.disabled = true;
      if (!dlg.open) dlg.showModal();
      await loadFonts();
      const blob = await toBlob(draw(data));
      const file = new File([blob], fileName(), { type: 'image/png' });
      if (current && current.url) URL.revokeObjectURL(current.url);
      current = { file, url: URL.createObjectURL(blob), site: data.site };
      img.src = current.url;
      img.hidden = false;
      wait.hidden = true;
      save.disabled = false;
      share.hidden = !(navigator.share && navigator.canShare && navigator.canShare({ files: [file] }));
    } catch (err) {
      if (dialog && dialog.open) P.closeModal(dialog);
      P.toast('ساخت کارت ممکن نشد، دوباره امتحان کن', 'error');
    } finally {
      delete trigger.dataset.busy;
    }
  };

  const sync = (box) => {
    const btn = box.querySelector('[data-support-btn]');
    const open = box.querySelector('[data-impact-open]');
    if (btn && open) open.hidden = !btn.classList.contains('is-done');
  };

  P.page((scope) => {
    const boxes = Array.from(scope.querySelectorAll('[data-support]')).filter((b) => b.querySelector('[data-impact-open]'));
    if (!boxes.length) return undefined;
    const observers = boxes.map((box) => {
      sync(box);
      const btn = box.querySelector('[data-support-btn]');
      const mo = new MutationObserver(() => sync(box));
      if (btn) mo.observe(btn, { attributes: true, attributeFilter: ['class'] });
      return mo;
    });
    const onClick = (e) => {
      const trigger = e.target.closest('[data-impact-open]');
      if (trigger) open(trigger);
    };
    scope.addEventListener('click', onClick);
    return () => {
      observers.forEach((mo) => mo.disconnect());
      scope.removeEventListener('click', onClick);
    };
  });

})();
