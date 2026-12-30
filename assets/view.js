(function () {
  'use strict';
  document.querySelectorAll('.bitcoin-block__converter').forEach(function (box) {
    const input = box.querySelector('input'), output = box.querySelector('output'), price = Number(box.dataset.price);
    if (!input || !output || !Number.isFinite(price) || price <= 0) return;
    const formatter = new Intl.NumberFormat(undefined, {style:'currency',currency:box.dataset.currency});
    input.addEventListener('input', function () {
      const sats = input.valueAsNumber;
      output.textContent = Number.isSafeInteger(sats) && sats >= 0 && sats <= 2100000000000000 ? formatter.format(sats / 100000000 * price) : '—';
    });
  });
})();
