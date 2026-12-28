(() => {
  'use strict';
  document.querySelectorAll('.marsa-video').forEach(panel => {
    panel.addEventListener('toggle', () => {
      if (!panel.open) panel.querySelector('video').pause();
    });
  });
  document.querySelectorAll('.marsa-guide .marsa-unit').forEach(control => {
    const origin = control.dataset.origin;
    const table = control.closest('.marsa-guide').querySelector('table');
    const buttons = control.querySelectorAll('button');
    const cells = table.querySelectorAll('td[data-raw]');
    const formatter = new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: 2 });
    buttons.forEach(button => button.addEventListener('click', () => {
      const chosen = button.dataset.unit;
      buttons.forEach(other => other.setAttribute('aria-pressed', String(other === button)));
      cells.forEach(cell => {
        const raw = cell.dataset.raw;
        if (!raw || origin === chosen) cell.textContent = raw;
        else {
          const value = Number(cell.dataset.number);
          cell.textContent = formatter.format(chosen === 'cm' ? value * 2.54 : value / 2.54);
        }
      });
      table.caption.textContent = button.textContent;
    }));
    control.hidden = false;
  });
})();
