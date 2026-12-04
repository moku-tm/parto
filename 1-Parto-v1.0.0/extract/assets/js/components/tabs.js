(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  function select(tabs, panes, key, attr, paneAttr) {
    let shown = null;
    tabs.forEach((t) => {
      const on = t.getAttribute(attr) === key;
      t.classList.toggle('active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.setAttribute('tabindex', on ? '0' : '-1');
    });
    panes.forEach((p) => {
      const on = p.getAttribute(paneAttr) === key;
      p.hidden = !on;
      if (on) shown = p;
    });
    return shown;
  }

  function keyNav(e, tabs, go) {
    const keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
    if (!keys.includes(e.key)) return;
    const i = tabs.indexOf(document.activeElement);
    if (i < 0) return;
    e.preventDefault();
    let j = i;
    if (e.key === 'ArrowLeft') j = (i + 1) % tabs.length;
    if (e.key === 'ArrowRight') j = (i - 1 + tabs.length) % tabs.length;
    if (e.key === 'Home') j = 0;
    if (e.key === 'End') j = tabs.length - 1;
    tabs[j].focus();
    go(tabs[j]);
  }

  function reveal(tab) {
    const bar = tab.parentElement;
    if (!bar || bar.scrollWidth <= bar.clientWidth) return;
    const b = bar.getBoundingClientRect();
    const t = tab.getBoundingClientRect();
    if (t.left < b.left || t.right > b.right) {
      bar.scrollBy({ left: t.left - b.left - (b.width - t.width) / 2, behavior: P.reduceMotion() ? 'auto' : 'smooth' });
    }
  }

  function initCurves(scope) {
    const offs = [];
    scope.querySelectorAll('[data-curve]').forEach((card) => {
      const tabs = Array.from(card.querySelectorAll('[data-curve-tab]'));
      if (tabs.length < 2) return;
      const panes = Array.from(card.querySelectorAll('[data-curve-pane]'));
      const go = (tab) => { select(tabs, panes, tab.getAttribute('data-curve-tab'), 'data-curve-tab', 'data-curve-pane'); reveal(tab); };
      const onClick = (e) => { const t = e.target.closest('[data-curve-tab]'); if (t && card.contains(t)) go(t); };
      const onKey = (e) => keyNav(e, tabs, go);
      card.addEventListener('click', onClick);
      card.addEventListener('keydown', onKey);
      offs.push(() => { card.removeEventListener('click', onClick); card.removeEventListener('keydown', onKey); });
    });
    return () => offs.forEach((f) => f());
  }

  function initPageTabs(scope) {
    const bar = scope.querySelector('[data-ptabs]');
    if (!bar) return undefined;
    const tabs = Array.from(bar.querySelectorAll('[data-ptab]'));
    const panes = Array.from(scope.querySelectorAll('[data-pane]'));
    if (!tabs.length || !panes.length) return undefined;
    const go = (tab) => {
      const key = tab.getAttribute('data-ptab');
      const pane = select(tabs, panes, key, 'data-ptab', 'data-pane');
      reveal(tab);
      try {
        const u = new URL(location.href);
        if (u.searchParams.get('tab') !== key) {
          u.searchParams.set('tab', key);
          history.replaceState(history.state, '', u.href);
        }
      } catch (err) {}
      if (pane) requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
    };
    const onClick = (e) => {
      const t = e.target.closest('[data-ptab]');
      if (!t || !bar.contains(t)) return;
      if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      e.preventDefault();
      go(t);
    };
    const onKey = (e) => keyNav(e, tabs, go);
    bar.addEventListener('click', onClick);
    bar.addEventListener('keydown', onKey);
    const active = tabs.find((t) => t.classList.contains('active'));
    if (active) requestAnimationFrame(() => { if (bar.isConnected) reveal(active); });
    return () => { bar.removeEventListener('click', onClick); bar.removeEventListener('keydown', onKey); };
  }

  P.page((scope) => {
    const a = initCurves(scope);
    const b = initPageTabs(scope);
    return () => { a?.(); b?.(); };
  });
})();
