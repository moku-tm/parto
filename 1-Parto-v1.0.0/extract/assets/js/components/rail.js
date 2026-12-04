(function () {
  'use strict';

  const root = document.documentElement;
  const key = root.getAttribute('data-rail-key');

  function sync() {
    const open = root.getAttribute('data-rail') === 'open';
    const text = open ? 'بستن منو' : 'باز نگه داشتن منو';
    document.querySelectorAll('[data-rail-toggle]').forEach((btn) => {
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      btn.setAttribute('aria-label', text);
      btn.setAttribute('title', text);
      const label = btn.querySelector('[data-rail-toggle-label]');
      if (label) label.textContent = text;
    });
  }

  function toggle() {
    const open = root.getAttribute('data-rail') !== 'open';
    if (open) root.setAttribute('data-rail', 'open');
    else root.removeAttribute('data-rail');
    try {
      if (key) localStorage.setItem(key, open ? 'open' : 'closed');
    } catch (e) {}
    sync();
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-rail-toggle]');
    if (!btn) return;
    e.preventDefault();
    toggle();
  });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', sync);
  else sync();
})();
