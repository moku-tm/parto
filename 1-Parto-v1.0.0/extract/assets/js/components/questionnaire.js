(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  P.component('questionnaire', (form) => {
    const steps = Array.from(form.querySelectorAll('[data-qn-step]'));
    const back = form.querySelector('[data-qn-back]');
    const next = form.querySelector('[data-qn-next]');
    const submit = form.querySelector('[data-qn-submit]');
    const count = form.querySelector('[data-qn-count]');
    const progress = form.querySelector('[data-qn-progress]');
    const bar = progress ? progress.querySelector('span') : null;
    const error = form.querySelector('[data-qn-error]');
    let index = 0;

    form.classList.add('is-stepped');

    const answered = (step) => {
      if (!step.hasAttribute('data-required')) return true;
      return !!step.querySelector('input:checked') || !!(step.querySelector('textarea')?.value.trim());
    };

    const show = (target) => {
      index = Math.max(0, Math.min(steps.length - 1, target));
      steps.forEach((step, i) => step.classList.toggle('is-on', i === index));
      back.hidden = index === 0;
      next.hidden = index === steps.length - 1;
      submit.hidden = index !== steps.length - 1;
      error.hidden = true;
      if (count) count.textContent = P.faDigits(`${index + 1} از ${steps.length}`);
      if (progress) progress.setAttribute('aria-valuenow', String(index + 1));
      if (bar) bar.style.setProperty('--qn-p', `${((index + 1) / steps.length) * 100}%`);
      const focusable = steps[index].querySelector('input, textarea');
      if (focusable && document.activeElement && form.contains(document.activeElement)) focusable.focus({ preventScroll: true });
    };

    const advance = () => {
      if (!answered(steps[index])) { error.hidden = false; return; }
      show(index + 1);
    };

    const onChange = (e) => {
      if (e.target.type !== 'radio') return;
      error.hidden = true;
      if (index < steps.length - 1) setTimeout(() => { if (answered(steps[index])) show(index + 1); }, P.reduceMotion() ? 0 : 220);
    };

    const onSubmit = (e) => {
      const missing = steps.findIndex((step) => !answered(step));
      if (missing === -1) return;
      e.preventDefault();
      show(missing);
      error.hidden = false;
    };

    const onBack = () => show(index - 1);
    back.addEventListener('click', onBack);
    next.addEventListener('click', advance);
    form.addEventListener('change', onChange);
    form.addEventListener('submit', onSubmit);
    show(0);

    return () => {
      back.removeEventListener('click', onBack);
      next.removeEventListener('click', advance);
      form.removeEventListener('change', onChange);
      form.removeEventListener('submit', onSubmit);
    };
  });
})();
