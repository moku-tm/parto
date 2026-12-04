(function () {
  'use strict';

  document.addEventListener('change', (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;
    const box = input.closest('[data-file-pick]');
    const name = box && box.querySelector('[data-file-name]');
    if (!name) return;
    const file = input.files && input.files[0];
    name.textContent = file ? file.name : 'فایلی انتخاب نشده';
    box.classList.toggle('has-file', !!file);
  });
})();
