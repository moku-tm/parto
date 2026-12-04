(function () {
  'use strict';

  const TYPES = { 1: 'آب', 2: 'برق', 3: 'گاز', 4: 'تلفن ثابت', 5: 'تلفن همراه', 6: 'عوارض شهرداری', 8: 'مالیات', 9: 'جریمهٔ رانندگی' };
  const BARGHEMAN = 'https://bargheman.com';

  function digits(value) {
    return String(value || '')
      .replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
      .replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
      .replace(/[\s\-‌‏‎_–—]/g, '');
  }

  function cb(s) {
    let sum = 0;
    for (let i = 0; i < s.length; i++) {
      sum += Number(s[s.length - 1 - i]) * (2 + (i % 6));
    }
    const r = sum % 11;
    return r < 2 ? 0 : 11 - r;
  }

  function checkBill(bill) {
    if (bill === '') return { error: 'شناسهٔ قبض را وارد کنید' };
    if (!/^\d+$/.test(bill)) return { error: 'شناسهٔ قبض فقط باید رقم باشد' };
    if (bill.length < 6 || bill.length > 13) return { error: 'شناسهٔ قبض باید ۶ تا ۱۳ رقم باشد' };
    if (Number(bill[bill.length - 1]) !== cb(bill.slice(0, -1))) return { error: 'رقم کنترلی شناسهٔ قبض درست نیست' };
    const type = TYPES[Number(bill[bill.length - 2])];
    if (!type) return { error: 'نوع قبض از روی این شناسه شناخته نشد' };
    return { type, isPower: bill[bill.length - 2] === '2' };
  }

  function checkPay(pay, bill) {
    if (pay === '') return { rial: null };
    if (!/^\d+$/.test(pay)) return { error: 'شناسهٔ پرداخت فقط باید رقم باشد' };
    if (pay.length < 6 || pay.length > 13) return { error: 'شناسهٔ پرداخت باید ۶ تا ۱۳ رقم باشد' };
    if (Number(pay[pay.length - 2]) !== cb(pay.slice(0, -2))) return { error: 'رقم کنترلی شناسهٔ پرداخت درست نیست' };
    if (bill !== null && Number(pay[pay.length - 1]) !== cb(bill + pay.slice(0, -1))) return { error: 'شناسهٔ پرداخت با این شناسهٔ قبض جور نیست' };
    const rial = Number(pay.slice(0, -5)) * 1000;
    if (!(rial > 0)) return { error: 'مبلغ این شناسهٔ پرداخت صفر است' };
    return { rial, year: pay[pay.length - 5], period: pay.slice(-4, -2) };
  }

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text).catch(() => legacyCopy(text));
    return legacyCopy(text);
  }

  function legacyCopy(text) {
    return new Promise((resolve, reject) => {
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      const ok = document.execCommand('copy');
      ta.remove();
      if (ok) resolve(); else reject(new Error('copy'));
    });
  }

  function mount(root) {
    const P = window.Parto || {};
    const fa = P.faNumber || String;
    const faD = P.faDigits || String;
    const toast = P.toast || (() => {});
    const form = root.querySelector('[data-bill-form]');
    const billIn = root.querySelector('[data-bill-id]');
    const payIn = root.querySelector('[data-pay-id]');
    const billErr = root.querySelector('[data-bill-error]');
    const payErr = root.querySelector('[data-pay-error]');
    const out = root.querySelector('[data-bill-result]');
    if (!form || !billIn || !payIn || !out) return undefined;
    let current = null;

    const setError = (input, box, msg) => {
      box.textContent = msg || '';
      box.hidden = !msg;
      if (msg) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid');
    };

    const field = (label, value) => {
      const d = document.createElement('div');
      d.className = 'bill-fact';
      const l = document.createElement('span');
      l.className = 'muted small';
      l.textContent = label;
      const v = document.createElement('b');
      v.className = 'num';
      v.textContent = value;
      d.append(l, v);
      return d;
    };

    const render = (r) => {
      out.querySelector('[data-bill-type]').textContent = 'قبض ' + r.type;
      const facts = out.querySelector('[data-bill-facts]');
      facts.replaceChildren(...(r.rial === null ? [] : [
        field('مبلغ', fa(r.rial / 10) + ' تومان'),
        field('به ریال', fa(r.rial) + ' ریال'),
        field('سال', faD(r.year)),
        field('دوره', faD(r.period)),
      ]));
      facts.hidden = r.rial === null;
      const hint = out.querySelector('[data-bill-hint]');
      if (hint) hint.hidden = r.rial !== null;
      out.querySelector('[data-bill-copy] [data-copy-label]').textContent = r.rial === null ? 'کپی شناسهٔ قبض' : 'کپی شناسه‌ها';
      out.querySelector('[data-bill-pay]').hidden = !r.isPower;
      out.querySelector('[data-bill-copy]').hidden = r.isPower;
      out.hidden = false;
    };

    const onSubmit = (e) => {
      e.preventDefault();
      const bill = digits(billIn.value);
      const pay = digits(payIn.value);
      billIn.value = bill;
      payIn.value = pay;
      const b = checkBill(bill);
      const p = b.error && pay === '' ? {} : checkPay(pay, b.error ? null : bill);
      setError(billIn, billErr, b.error);
      setError(payIn, payErr, p.error);
      if (b.error || p.error) {
        current = null;
        out.hidden = true;
        (b.error ? billIn : payIn).focus();
        return;
      }
      current = { bill, pay, ...b, ...p };
      render(current);
    };

    const ids = () => 'شناسه قبض: ' + current.bill + (current.pay ? ' شناسه پرداخت: ' + current.pay : '');
    const copied = () => (current.pay ? 'شناسه‌ها کپی شد' : 'شناسهٔ قبض کپی شد');

    const onPay = () => {
      if (!current) return;
      copyText(ids()).then(() => toast(copied(), 'success')).catch(() => toast('کپی ممکن نشد؛ شناسه‌ها را دستی وارد کنید', 'error'));
      const a = document.createElement('a');
      a.href = BARGHEMAN;
      a.target = '_blank';
      a.rel = 'noopener';
      document.body.appendChild(a);
      a.click();
      a.remove();
    };

    const onCopy = () => {
      if (!current) return;
      copyText(ids()).then(() => toast(copied(), 'success')).catch(() => toast('کپی ممکن نشد؛ شناسه‌ها را دستی بنویسید', 'error'));
    };

    const onInput = (e) => {
      const input = e.target;
      if (input === billIn) setError(billIn, billErr, '');
      if (input === payIn) setError(payIn, payErr, '');
    };

    const payBtn = out.querySelector('[data-bill-pay]');
    const copyBtn = out.querySelector('[data-bill-copy]');
    form.addEventListener('submit', onSubmit);
    form.addEventListener('input', onInput);
    payBtn.addEventListener('click', onPay);
    copyBtn.addEventListener('click', onCopy);
    return () => {
      form.removeEventListener('submit', onSubmit);
      form.removeEventListener('input', onInput);
      payBtn.removeEventListener('click', onPay);
      copyBtn.removeEventListener('click', onCopy);
    };
  }

  window.PartoBill = { cb, digits, checkBill, checkPay };

  const start = (scope) => {
    const root = (scope || document).querySelector('[data-bill]');
    return root ? mount(root) : undefined;
  };
  if (window.Parto && window.Parto.page) window.Parto.page(start);
  else document.addEventListener('DOMContentLoaded', () => start(document));
})();
