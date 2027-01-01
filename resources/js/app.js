import './bootstrap';
import { initConfirmations } from './shared/confirmations';
import { initForms } from './shared/forms';
import { initLineItems } from './shared/line-items';
import { initTables } from './shared/tables';
import { initToasts } from './shared/toasts';

initToasts();
initConfirmations();
initLineItems();
initForms();
initTables();

// A long menu opens at the page you are on.
document.querySelector('.gf-nav .active')?.scrollIntoView({ block: 'nearest' });

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-print-label]')) {
        document.body.classList.add('gf-printing-label');
        window.addEventListener('afterprint', () => document.body.classList.remove('gf-printing-label'), { once: true });
        window.print();
    }

    if (event.target.closest('[data-print]')) {
        window.print();
    }
});

// Chart.js is large, so only pages with a chart download it.
if (document.querySelector('[data-chart]')) {
    import('./libraries/chart').then(({ initCharts }) => initCharts());
}
