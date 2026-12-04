(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  const normalize = (value) => P.faDigits(value.replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d))).replace(/[-.]/g, '/'));

  P.component('date-range', (form) => {
    const inputs = Array.from(form.querySelectorAll('[data-jalali]'));
    const onInput = (e) => {
      const input = e.target;
      const caret = input.selectionStart;
      input.value = normalize(input.value);
      if (caret !== null) input.setSelectionRange(caret, caret);
    };
    inputs.forEach((input) => input.addEventListener('input', onInput));
    return () => inputs.forEach((input) => input.removeEventListener('input', onInput));
  });
})();
