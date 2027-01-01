import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';
import { formatMoney } from '../shared/format';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

/** Draws every <canvas data-chart> rendered by the shared.charts.revenue component. */
export function initCharts() {
    const styles = getComputedStyle(document.documentElement);
    const token = (name) => styles.getPropertyValue(name).trim();

    const reducesMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = token('--gf-text-muted');

    document.querySelectorAll('[data-chart]').forEach((canvas) => {
        const { labels, values } = JSON.parse(canvas.dataset.chart);

        new Chart(canvas, {
            type: 'bar',
            data: { labels, datasets: [{ data: values, backgroundColor: token('--gf-primary'), hoverBackgroundColor: token('--gf-accent'), borderRadius: 4, maxBarThickness: 36 }] },
            options: {
                maintainAspectRatio: false,
                animation: reducesMotion ? false : { duration: 450, easing: 'easeOutQuart' },
                // Bars grow upwards only; sliding sideways would show them under the wrong date.
                animations: { x: false, width: false },
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16 } },
                    y: { beginAtZero: true, border: { display: false }, grid: { color: token('--gf-border') }, ticks: { callback: (value) => formatMoney(value, 0) } },
                },
                plugins: { tooltip: { backgroundColor: token('--gf-text'), padding: 10, cornerRadius: 6, displayColors: false, callbacks: { label: ({ parsed }) => formatMoney(parsed.y) } } },
            },
        });
    });
}
