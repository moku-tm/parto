(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  const copyText = async (text) => {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text);
      return;
    }
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    const ok = document.execCommand('copy');
    area.remove();
    if (!ok) throw new Error('copy');
  };

  P.page((scope) => {
    const box = scope.querySelector('[data-report]');
    if (!box) return undefined;
    const onClick = async (e) => {
      const print = e.target.closest('[data-report-print]');
      if (print) { window.print(); return; }
      const btn = e.target.closest('[data-copy]');
      if (!btn) return;
      const source = document.getElementById(btn.dataset.copy);
      if (!source) return;
      try {
        await copyText(source.textContent || '');
        P.toast('متن کپی شد', 'success');
      } catch (err) {
        P.toast('کپی ممکن نشد؛ متن را دستی انتخاب کنید', 'error');
      }
    };
    box.addEventListener('click', onClick);
    return () => box.removeEventListener('click', onClick);
  });
})();
