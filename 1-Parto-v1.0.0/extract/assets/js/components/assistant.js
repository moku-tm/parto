(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  const KEY = 'parto-chats';
  const DRAFT = 'parto-chat-draft';
  const MAX_CHATS = 40;
  const MAX_ITEMS = 60;
  const STEPS = {
    status: 'وضعیت لحظه‌ای برق، گاز و هوا خوانده شد',
    forecast: 'پیش‌بینی ۲۴ ساعت آینده بررسی شد',
    national: 'پیک شبکهٔ سراسری خوانده شد',
    scenario: 'اثر همراهی مردم برآورد شد',
    alerts: 'هشدارهای فعال بررسی شد',
    bill: 'شناسهٔ قبض بررسی شد',
  };
  const THINK = ['دارم وضعیت لحظه‌ای رو می‌خونم', 'دارم پیش‌بینی ساعت‌های بعد رو نگاه می‌کنم', 'دارم جواب رو آماده می‌کنم'];

  const sprite = () => (document.querySelector('use[href*="icons.svg"]')?.getAttribute('href') || '').split('#')[0];
  const ic = (id, cls) => {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', 'ic' + (cls ? ' ' + cls : ''));
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS(ns, 'use');
    use.setAttribute('href', sprite() + '#' + (id.startsWith('ti-') ? id : 'i-' + id));
    svg.appendChild(use);
    return svg;
  };
  const h = (tag, attrs, ...kids) => {
    const n = document.createElement(tag);
    Object.entries(attrs || {}).forEach(([k, v]) => {
      if (v === null || v === undefined || v === false) return;
      if (k === 'class') n.className = v;
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
      else n.setAttribute(k, v === true ? '' : v);
    });
    kids.flat().forEach((c) => { if (c !== null && c !== undefined && c !== false) n.append(c instanceof Node ? c : String(c)); });
    return n;
  };
  const fa = (s) => P.faDigits ? P.faDigits(String(s)) : String(s);
  const norm = (s) => String(s || '').replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/\u200c/g, ' ').trim();
  const uid = () => Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
  const load = () => { try { const v = JSON.parse(localStorage.getItem(KEY) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; } };
  const coarse = () => window.matchMedia('(pointer: coarse)').matches;

  P.component('assistant', (box) => {
    const root = box.closest('.page') || box;
    const q = (s) => root.querySelector(s);
    const side = q('[data-chat-side]');
    const scrim = q('[data-chat-scrim]');
    const list = q('[data-chat-list]');
    const search = q('[data-chat-search]');
    const main = q('[data-chat-main]');
    const titleEl = q('[data-chat-title]');
    const conn = q('[data-chat-conn]');
    const menuBtn = q('[data-chat-menu]');
    const msgs = q('[data-chat-msgs]');
    const inner = q('[data-chat-inner]');
    const form = q('[data-chat-form]');
    const ta = q('[data-chat-input]');
    if (!form || !ta) return;
    const sendBtn = q('[data-chat-send]');
    const count = q('[data-chat-count]');
    const suggest = q('[data-chat-suggest]');
    const dlg = q('[data-chat-dialog]');
    const token = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    let data = { home: null };
    try { data = JSON.parse(q('[data-chat-data]')?.textContent || '{}'); } catch (e) {}
    let home = data.home || null;

    let chats = load().filter((c) => c && c.id && Array.isArray(c.items));
    chats.forEach((c) => c.items.forEach((it) => { if (it.role !== 'user' && !it.data) it.data = { stopped: true }; }));
    let current = null;
    let draftSlug = home ? home.slug : '';
    let run = null;
    let stick = true;
    const save = () => {
      chats.sort((a, b) => (b.pinned ? 1 : 0) - (a.pinned ? 1 : 0) || b.at - a.at);
      try { localStorage.setItem(KEY, JSON.stringify(chats.slice(0, MAX_CHATS))); } catch (e) {}
    };

    const copy = (t) => {
      if (!navigator.clipboard) return;
      navigator.clipboard.writeText(t || '').then(() => P.toast('کپی شد', 'success')).catch(() => P.toast('کپی ممکن نشد', 'error'));
    };

    const popMenu = (anchor, items) => {
      document.querySelector('.menu-pop.chat-menu')?.remove();
      const m = h('div', { class: 'menu-pop chat-menu', role: 'menu' }, items.map((it) => it === 'sep' ? h('hr') : h('button', { type: 'button', role: 'menuitem', class: it.danger ? 'danger' : '', onclick: () => { close(); it.run(); } }, ic(it.icon, 'sm'), it.label)));
      document.body.appendChild(m);
      const r = anchor instanceof Element ? anchor.getBoundingClientRect() : { left: anchor.x, right: anchor.x, top: anchor.y, bottom: anchor.y };
      const w = m.offsetWidth; const hh = m.offsetHeight;
      let left = anchor instanceof Element ? r.right - w : r.left - w;
      if (left + w > innerWidth - 8) left = innerWidth - w - 8;
      if (left < 8) left = 8;
      let top = r.bottom + 6;
      if (top + hh > innerHeight - 8) top = Math.max(8, r.top - hh - 6);
      m.style.left = left + 'px'; m.style.top = top + 'px';
      m.querySelector('button')?.focus();
      const out = (e) => { if (!m.contains(e.target)) close(); };
      const esc = (e) => { if (e.key === 'Escape') { e.stopPropagation(); close(); } };
      function close() { m.remove(); document.removeEventListener('mousedown', out, true); document.removeEventListener('keydown', esc, true); window.removeEventListener('resize', close); }
      setTimeout(() => { document.addEventListener('mousedown', out, true); document.addEventListener('keydown', esc, true); window.addEventListener('resize', close); });
    };

    const ask2 = ({ title, text, ok, danger, value }) => new Promise((resolve) => {
      const f = dlg.querySelector('form');
      const field = dlg.querySelector('[data-chat-dialog-field]');
      const input = dlg.querySelector('[data-chat-dialog-input]');
      const okBtn = dlg.querySelector('[data-chat-dialog-ok]');
      dlg.querySelector('[data-chat-dialog-title]').textContent = title;
      dlg.querySelector('[data-chat-dialog-text]').textContent = text || '';
      field.classList.toggle('hidden', value === undefined);
      okBtn.textContent = ok;
      okBtn.classList.toggle('danger', !!danger);
      if (value !== undefined) input.value = value;
      let done = false;
      const finish = (v) => { if (done) return; done = true; f.removeEventListener('submit', onSub); dlg.removeEventListener('close', onClose); resolve(v); };
      const onSub = (e) => { e.preventDefault(); const v = value !== undefined ? input.value.trim() : true; finish(v || null); P.closeModal(dlg); };
      const onClose = () => finish(null);
      f.addEventListener('submit', onSub);
      dlg.addEventListener('close', onClose);
      dlg.showModal();
      if (value !== undefined) setTimeout(() => { input.focus(); input.select(); }, 40);
    });

    const openSide = (on) => { side.classList.toggle('open', on); scrim.classList.toggle('on', on); };

    const bucket = (c) => {
      if (c.pinned) return 'سنجاق‌شده';
      const now = new Date();
      const day0 = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
      if (c.at >= day0) return 'امروز';
      if (c.at >= day0 - 864e5) return 'دیروز';
      if (c.at >= day0 - 7 * 864e5) return '۷ روز گذشته';
      if (c.at >= day0 - 30 * 864e5) return '۳۰ روز گذشته';
      return 'قدیمی‌تر';
    };

    const convMenu = (anchor, c) => popMenu(anchor, [
      { icon: 'pin', label: c.pinned ? 'برداشتن سنجاق' : 'سنجاق کردن', run: () => { c.pinned = !c.pinned; save(); renderList(); } },
      { icon: 'pencil', label: 'تغییر نام', run: async () => { const v = await ask2({ title: 'تغییر نام گفتگو', ok: 'ذخیره', value: c.title }); if (v) { c.title = v.slice(0, 60); save(); renderList(); if (current === c) titleEl.textContent = c.title; } } },
      'sep',
      { icon: 'trash-2', label: 'حذف گفتگو', danger: true, run: async () => {
        const ok = await ask2({ title: 'این گفتگو حذف شود؟', text: 'این کار قابل بازگشت نیست.', ok: 'حذف گفتگو', danger: true });
        if (!ok) return;
        chats = chats.filter((x) => x.id !== c.id); save();
        if (current && current.id === c.id) open(null); else renderList();
        P.toast('گفتگو حذف شد', 'success');
      } },
    ]);

    const renderList = () => {
      const term = norm(search.value);
      list.replaceChildren();
      const rows = chats.filter((c) => !term || norm(c.title).includes(term) || c.items.some((i) => norm(i.text || '').includes(term)));
      if (!rows.length) { list.appendChild(h('div', { class: 'empty small' }, term ? 'گفتگویی پیدا نشد' : 'هنوز گفتگویی نداری')); return; }
      let last = null;
      rows.forEach((c) => {
        const b = bucket(c);
        if (!term && b !== last) { list.appendChild(h('div', { class: 'conv-group' }, b)); last = b; }
        const go = () => { openSide(false); open(c.id); };
        const busy = run && run.chat === c;
        list.appendChild(h('div', { class: 'conv' + (current && current.id === c.id ? ' active' : ''), role: 'listitem', tabindex: '0', onclick: go, onkeydown: (e) => { if (e.key === 'Enter') go(); } },
          busy ? ic('loader', 'sm spin') : (c.pinned ? ic('pin', 'sm') : null),
          h('span', { class: 't' }, c.title || 'گفتگوی بی‌نام'),
          h('span', { class: 'acts' }, h('button', { type: 'button', class: 'btn icon', 'aria-label': 'گزینه‌های گفتگو', onclick: (e) => { e.stopPropagation(); convMenu(e.currentTarget, c); } }, ic('ellipsis', 'sm')))));
      });
    };

    const toBottom = (force) => { if (force || stick) requestAnimationFrame(() => { msgs.scrollTop = msgs.scrollHeight; }); };
    msgs.addEventListener('scroll', () => { stick = msgs.scrollHeight - msgs.scrollTop - msgs.clientHeight < 40; }, { passive: true });

    const selected = (n) => { const s = getSelection(); return s && !s.isCollapsed && n.contains(s.anchorNode) ? s.toString() : ''; };
    const bindMenu = (node, it) => {
      const items = () => {
        const picked = selected(node);
        const arr = [];
        if (picked) arr.push({ icon: 'copy', label: 'کپی متن انتخاب‌شده', run: () => copy(picked) });
        arr.push({ icon: 'file-text', label: picked ? 'کپی کل پیام' : 'کپی', run: () => copy(textOf(it)) });
        if (it.role === 'user') {
          arr.push({ icon: 'pencil', label: 'ویرایش', run: () => editUser(it) });
          arr.push({ icon: 'refresh-cw', label: 'ارسال دوباره', run: () => resend(it, it.text) });
        } else if (!run) arr.push({ icon: 'refresh-cw', label: 'نوشتن دوباره پاسخ', run: () => retry(it) });
        return arr;
      };
      node.addEventListener('contextmenu', (e) => { if (e.target.closest('a, input, textarea, button')) return; e.preventDefault(); popMenu({ x: e.clientX, y: e.clientY }, items()); });
      let t = 0; let sx = 0; let sy = 0;
      node.addEventListener('touchstart', (e) => {
        if (e.touches.length !== 1 || e.target.closest('a, button, input, textarea')) return;
        sx = e.touches[0].clientX; sy = e.touches[0].clientY;
        t = setTimeout(() => { t = 0; if (navigator.vibrate) navigator.vibrate(8); popMenu({ x: sx, y: sy }, items()); }, 480);
      }, { passive: true });
      const cancel = () => { if (t) { clearTimeout(t); t = 0; } };
      node.addEventListener('touchmove', (e) => { if (Math.hypot(e.touches[0].clientX - sx, e.touches[0].clientY - sy) > 8) cancel(); }, { passive: true });
      node.addEventListener('touchend', cancel);
      node.addEventListener('touchcancel', cancel);
    };
    const textOf = (it) => it.role === 'user' ? it.text : (it.data && (it.data.answer || it.data.error)) || '';

    const userEl = (it, fresh) => {
      const meta = h('div', { class: 'meta' },
        h('button', { type: 'button', class: 'btn icon', 'aria-label': 'کپی پیام', title: 'کپی', onclick: () => copy(it.text) }, ic('copy', 'sm')),
        h('button', { type: 'button', class: 'btn icon', 'aria-label': 'ویرایش و ارسال دوباره', title: 'ویرایش', onclick: () => editUser(it) }, ic('pencil', 'sm')));
      const node = h('div', { class: 'msg user' + (fresh ? ' fresh' : '') }, h('div', { class: 'body' }, h('div', { class: 'bubble', dir: 'auto' }, it.text), meta));
      node.__it = it;
      bindMenu(node, it);
      return node;
    };

    const stepsEl = (tools) => {
      const list = (tools || []).filter((t) => STEPS[t]);
      if (!list.length) return null;
      const steps = h('div', { class: 'ai-status', hidden: true }, list.map((t) =>
        h('div', { class: 'ai-step done' }, ic('circle-check'), h('span', { class: 'lbl' }, STEPS[t]))));
      const btn = h('button', { type: 'button', class: 'ai-sum', 'aria-expanded': 'false' },
        ic('circle-check', 'sm'), h('span', null, 'تفکر انجام شد'), h('span', { class: 'muted' }, fa(list.length) + ' مرحله'), ic('chevron-down', 'sm ai-chev'));
      btn.addEventListener('click', () => {
        const open = steps.hidden;
        steps.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      return h('div', { class: 'ai-think' }, btn, steps);
    };

    const liveSteps = () => {
      const box = h('div', { class: 'ai-status is-live', role: 'status' });
      const next = (text) => {
        box.querySelectorAll('.ai-step.run').forEach((s) => {
          s.className = 'ai-step done';
          s.querySelector('svg')?.replaceWith(ic('circle-check'));
        });
        box.append(h('div', { class: 'ai-step run' }, ic('loader', 'spin'), h('span', { class: 'lbl' }, text)));
      };
      return { box, next };
    };

    const factsEl = (facts) => {
      if (!Array.isArray(facts) || !facts.length) return null;
      return h('div', { class: 'chat-facts' }, facts.map((f) => {
        const c = h('div', { class: 'chat-fact' }, h('span', { class: 'l' }, f.label), h('b', { class: 'v num' }, f.value), h('span', { class: 's' + (f.estimate ? ' est' : '') }, f.estimate ? 'برآورد' : f.source));
        if (f.level) c.dataset.level = f.level;
        return c;
      }));
    };

    const paras = (md, text) => {
      md.replaceChildren(...String(text || '').split(/\n+/).filter(Boolean).map((p) => h('p', null, p)));
    };

    const botEl = (it, fresh) => {
      const node = h('div', { class: 'msg bot' + (fresh ? ' fresh' : '') });
      node.__it = it;
      const body = h('div', { class: 'body' });
      node.appendChild(body);
      fillBot(body, it, false);
      bindMenu(node, it);
      return node;
    };

    const fillBot = (body, it, typing) => {
      body.replaceChildren();
      if (!it.data) {
        body.append(h('div', { class: 'thinking' }, h('span', { class: 'typing' }, h('i'), h('i'), h('i')), h('span', { class: 'lbl' }, THINK[0])));
        return null;
      }
      const d = it.data;
      if (d.error) {
        body.append(h('div', { class: 'err-box' },
          h('div', { class: 'row' }, ic('circle-alert', 'sm'), h('span', null, d.error)),
          h('button', { type: 'button', class: 'btn sm ghost', onclick: () => retry(it) }, ic('refresh-cw', 'sm'), 'تلاش دوباره')));
        return null;
      }
      if (d.stopped && !d.answer) {
        body.append(h('div', { class: 'note' }, ic('square', 'sm'), 'نوشتن پاسخ متوقف شد'));
        return null;
      }
      const think = stepsEl(d.tools);
      if (think) body.append(think);
      const md = h('div', { class: 'md' });
      body.append(md);
      const extra = h('div', { class: 'extra' });
      const meta = h('div', { class: 'meta' });
      body.append(extra, meta);
      const finish = () => {
        md.classList.remove('cursor-blink');
        const f = factsEl(d.facts);
        if (f) extra.append(f);
        if (d.link && /^https:\/\//.test(d.link.href || '')) {
          extra.append(h('a', { class: 'btn sm ghost chat-link', href: d.link.href, target: '_blank', rel: 'noopener' }, ic('ti-bolt', 'sm'), d.link.label || 'پرداخت'));
        }
        if (d.stopped) extra.append(h('div', { class: 'note' }, ic('square', 'sm'), 'نوشتن پاسخ متوقف شد'));
        meta.append(
          h('button', { type: 'button', class: 'btn icon', 'aria-label': 'کپی پاسخ', title: 'کپی', onclick: () => copy(d.answer) }, ic('copy', 'sm')),
          h('button', { type: 'button', class: 'btn icon', 'aria-label': 'نوشتن دوباره پاسخ', title: 'نوشتن دوباره', onclick: () => retry(it) }, ic('refresh-cw', 'sm')),
          h('span', { class: 'sep' }, '·'),
          h('span', null, d.mode === 'agent' ? 'مدل زبانی و دادهٔ لحظه‌ای' : 'دادهٔ لحظه‌ای'));
      };
      if (!typing) { paras(md, d.answer); finish(); return null; }
      return { md, finish };
    };

    const typeOut = (target, text, signal) => new Promise((resolve) => {
      const words = String(text || '').split(/(\s+)/);
      let i = 0;
      target.md.classList.add('cursor-blink');
      const tick = () => {
        if (signal.stopped) { resolve(false); return; }
        i = Math.min(words.length, i + 2 + Math.floor(Math.random() * 3));
        paras(target.md, words.slice(0, i).join(''));
        toBottom();
        if (i >= words.length) { resolve(true); return; }
        setTimeout(tick, (typeof P.reduceMotion === 'function' ? P.reduceMotion() : P.reduceMotion) ? 0 : 28);
      };
      tick();
    });

    const renderEmpty = () => {
      main.classList.add('is-empty');
      suggest.classList.remove('hidden');
      inner.replaceChildren(h('div', { class: 'chat-empty' },
        h('div', { class: 'chat-mark', 'aria-hidden': 'true' }, ic('sparkles')),
        h('h2', null, 'امروز چی بپرسیم؟'),
        h('p', null, 'به وضعیت همین لحظهٔ برق، گاز، دما و هوای ۳۱ استان و پیش‌بینی ۲۴ ساعت آینده دسترسی دارم. بپرس الان وقتشه یا نه.')));
    };

    const slugNow = () => (current && current.slug) || draftSlug || (home && home.slug) || '';
    const renderMsgs = () => {
      const has = current && current.items.length > 0;
      titleEl.textContent = has ? current.title : 'گفتگوی تازه';
      menuBtn.classList.toggle('hidden', !has);
      if (!has) { renderEmpty(); return; }
      main.classList.remove('is-empty');
      suggest.classList.add('hidden');
      inner.replaceChildren(...current.items.map((it) => it.role === 'user' ? userEl(it, false) : botEl(it, false)));
      stick = true;
      toBottom(true);
    };

    const open = (id) => {
      current = id ? chats.find((c) => c.id === id) || null : null;
      if (!current) draftSlug = home ? home.slug : '';
      try { ta.value = localStorage.getItem(DRAFT + ':' + (current ? current.id : 'new')) || ''; } catch (e) { ta.value = ''; }
      grow();
      renderList();
      renderMsgs();
      paintSend();
    };

    const grow = () => {
      ta.style.height = 'auto';
      ta.style.height = Math.min(ta.scrollHeight, 240) + 'px';
      const n = ta.value.length;
      count.textContent = n > 220 ? fa(n) + ' از ' + fa(300) : '';
    };
    const keepDraft = () => { try { localStorage.setItem(DRAFT + ':' + (current ? current.id : 'new'), ta.value); } catch (e) {} };
    const dropDraft = () => { try { localStorage.removeItem(DRAFT + ':' + (current ? current.id : 'new')); } catch (e) {} };

    const paintSend = () => {
      const busy = !!run;
      sendBtn.replaceChildren(ic(busy ? 'square' : 'send', 'sm'));
      sendBtn.setAttribute('aria-label', busy ? 'توقف نوشتن پاسخ' : 'ارسال');
      sendBtn.title = busy ? 'توقف' : 'ارسال';
      sendBtn.classList.toggle('danger', busy);
    };

    const faNum = (n) => Number(n).toLocaleString('fa-IR');
    const quota = { left: Number(conn?.dataset.left ?? NaN), limit: Number(conn?.dataset.limit ?? NaN) };
    const setConn = () => {
      if (!conn) return;
      const on = navigator.onLine;
      const hasQuota = Number.isFinite(quota.left) && Number.isFinite(quota.limit);
      conn.classList.toggle('off', !on || (hasQuota && quota.left <= 0));
      conn.lastElementChild.textContent = !on ? 'آفلاین' : hasQuota ? `${faNum(quota.left)} از ${faNum(quota.limit)} پیام امروز` : 'متصل';
    };
    const takeQuota = (json) => {
      if (json && json.quota && Number.isFinite(Number(json.quota.left))) {
        quota.left = Number(json.quota.left);
        quota.limit = Number(json.quota.limit);
        setConn();
      }
    };

    const request = async (text, slug, history, signal) => {
      if (!navigator.onLine) return { error: 'اتصال برقرار نیست. پس از وصل شدن اینترنت دوباره بپرسید.' };
      const body = new FormData();
      body.append('question', text);
      body.append('slug', slug || '');
      body.append('history', JSON.stringify(history));
      body.append('_token', token());
      try {
        const res = await fetch(P.base + '/api/assistant', { method: 'POST', body, credentials: 'same-origin', signal, headers: { 'X-CSRF-Token': token(), Accept: 'application/json' } });
        const json = await res.json().catch(() => ({}));
        takeQuota(json);
        return res.ok && json.ok ? json : { error: json.error || 'الان پاسخ آماده نشد. چند لحظه بعد دوباره بپرسید.' };
      } catch (e) {
        if (e && e.name === 'AbortError') return { stopped: true };
        return { error: 'اتصال برقرار نیست. چند لحظه بعد دوباره بپرسید.' };
      }
    };

    const historyOf = (c, upto) => c.items.slice(0, upto).filter((it) => it.role === 'user' || (it.data && it.data.answer)).slice(-6).map((it) => ({ role: it.role === 'user' ? 'user' : 'assistant', text: textOf(it) }));

    const ask = async (text, opts = {}) => {
      text = String(text || '').replace(/\s+/g, ' ').trim().slice(0, 300);
      if (text.length < 2) return false;
      if (run) { P.toast('پاسخ قبلی هنوز در حال نوشتنه؛ صبر کن یا متوقفش کن', 'info'); return false; }
      if (!current) {
        current = { id: uid(), title: text.slice(0, 48), at: Date.now(), pinned: false, slug: draftSlug || (home ? home.slug : ''), items: [] };
        chats.unshift(current);
        dropDraftNew();
      }
      const chat = current;
      if (opts.replaceFrom !== undefined) chat.items = chat.items.slice(0, opts.replaceFrom);
      chat.at = Date.now();
      const u = { id: uid(), role: 'user', text, at: Date.now() };
      chat.items.push(u);
      const b = { id: uid(), role: 'bot', at: Date.now(), data: null };
      chat.items.push(b);
      save();
      renderList();
      if (current !== chat) return true;
      if (opts.replaceFrom !== undefined) renderMsgs();
      else {
        if (inner.querySelector('.chat-empty')) inner.replaceChildren();
        main.classList.remove('is-empty');
        suggest.classList.add('hidden');
        titleEl.textContent = chat.title;
        menuBtn.classList.remove('hidden');
        inner.appendChild(userEl(u, true));
      }
      const wait = h('div', { class: 'msg bot fresh' });
      const wb = h('div', { class: 'body' });
      const live = liveSteps();
      live.next(THINK[0]);
      wb.append(live.box);
      wait.appendChild(wb);
      if (opts.replaceFrom !== undefined) inner.lastElementChild?.remove();
      inner.appendChild(wait);
      stick = true;
      toBottom(true);

      const ctrl = new AbortController();
      const signal = { stopped: false };
      run = { chat, ctrl, signal };
      paintSend();
      renderList();
      let k = 0;
      const rot = setInterval(() => { if (k < THINK.length - 1) { k += 1; live.next(THINK[k]); } }, 1400);

      const res = await request(text, chat.slug, historyOf(chat, chat.items.length - 2), ctrl.signal);
      clearInterval(rot);
      b.data = res;
      if (res.county && res.county.slug && !chat.slug) chat.slug = res.county.slug;
      wait.__it = b;
      bindMenu(wait, b);
      if (res.answer && !signal.stopped && current === chat) {
        const target = fillBot(wb, b, true);
        const full = await typeOut(target, res.answer, signal);
        if (!full) b.data = Object.assign({}, res, { answer: target.md.textContent, stopped: true });
        target.finish();
      } else {
        if (signal.stopped && !res.answer) b.data = { stopped: true };
        if (current === chat) fillBot(wb, b, false);
      }
      chat.items = chat.items.slice(-MAX_ITEMS);
      run = null;
      save();
      paintSend();
      renderList();
      toBottom();
      return true;
    };
    const dropDraftNew = () => { try { localStorage.removeItem(DRAFT + ':new'); } catch (e) {} };

    const stop = () => { if (!run) return; run.signal.stopped = true; run.ctrl.abort(); };

    const resend = (it, text) => {
      if (!current) return false;
      const i = current.items.indexOf(it);
      if (i < 0) return false;
      return ask(text, { replaceFrom: i });
    };
    const retry = (botIt) => {
      if (!current || run) return;
      const i = current.items.indexOf(botIt);
      for (let j = i - 1; j >= 0; j--) if (current.items[j].role === 'user') return resend(current.items[j], current.items[j].text);
    };

    const editUser = (it) => {
      if (run) { P.toast('صبر کن پاسخ فعلی تموم بشه، بعد پیامت رو ویرایش کن', 'info'); return; }
      const node = Array.from(inner.children).find((n) => n.__it === it);
      if (!node || node.classList.contains('editing')) return;
      const area = h('textarea', { class: 'edit-ta', dir: 'auto', rows: '1', maxlength: '300', 'aria-label': 'ویرایش پیام' });
      area.value = it.text;
      const fit = () => { area.style.height = 'auto'; area.style.height = Math.min(320, area.scrollHeight) + 'px'; };
      const close = () => { wrap.remove(); node.classList.remove('editing'); };
      const go = () => { const t = area.value.trim(); if (!t) return; if (t === it.text.trim()) { close(); return; } close(); resend(it, t); };
      const wrap = h('div', { class: 'edit-box' }, area, h('div', { class: 'edit-bar' },
        h('button', { type: 'button', class: 'btn sm ghost', onclick: close }, 'لغو'),
        h('button', { type: 'button', class: 'btn sm', onclick: go }, 'ارسال')));
      area.addEventListener('input', fit);
      area.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { e.preventDefault(); close(); }
        else if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && !coarse()) { e.preventDefault(); go(); }
      });
      node.classList.add('editing');
      node.querySelector('.body').appendChild(wrap);
      requestAnimationFrame(() => { fit(); area.focus(); area.setSelectionRange(area.value.length, area.value.length); });
    };

    const onSubmit = (e) => {
      e.preventDefault();
      if (run) { stop(); return; }
      const t = ta.value;
      if (t.trim().length < 2) return;
      dropDraft();
      ta.value = '';
      grow();
      ask(t);
    };
    const onKey = (e) => { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && !coarse()) { e.preventDefault(); onSubmit(e); } };
    const onNew = () => { openSide(false); open(null); if (!coarse()) ta.focus(); };
    const onLocated = (e) => {
      const loc = e.detail;
      if (!loc) return;
      const old = home ? home.slug : '';
      home = { slug: loc.slug, province: loc.province, city: loc.city, source: loc.source };
      if (!current && (!draftSlug || draftSlug === old)) draftSlug = home.slug;
    };
    const onEsc = (e) => { if (e.key === 'Escape' && side.classList.contains('open')) openSide(false); };

    form.addEventListener('submit', onSubmit);
    ta.addEventListener('keydown', onKey);
    ta.addEventListener('input', () => { grow(); keepDraft(); });
    suggest.addEventListener('click', (e) => { const b = e.target.closest('[data-chat-sample]'); if (b) ask(b.textContent); });
    search.addEventListener('input', renderList);
    root.querySelectorAll('[data-chat-new]').forEach((b) => b.addEventListener('click', onNew));
    q('[data-chat-toggle]').addEventListener('click', () => openSide(!side.classList.contains('open')));
    scrim.addEventListener('click', () => openSide(false));
    q('[data-chat-close]').addEventListener('click', () => openSide(false));
    menuBtn.addEventListener('click', () => { if (current) convMenu(menuBtn, current); });
    window.addEventListener('online', setConn);
    window.addEventListener('offline', setConn);
    document.addEventListener('parto:located', onLocated);
    document.addEventListener('keydown', onEsc);

    setConn();
    open(null);
    const first = box.dataset.q;
    if (first) {
      box.dataset.q = '';
      try { history.replaceState(history.state, '', location.pathname); } catch (e) {}
      ask(first);
    } else if (!coarse()) setTimeout(() => ta.focus(), 60);

    return () => {
      stop();
      document.querySelector('.menu-pop.chat-menu')?.remove();
      window.removeEventListener('online', setConn);
      window.removeEventListener('offline', setConn);
      document.removeEventListener('parto:located', onLocated);
      document.removeEventListener('keydown', onEsc);
    };
  });
})();
