import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
Alpine.start();

window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-chart]').forEach((el) => {
        const type = el.dataset.chart;
        const data = JSON.parse(el.dataset.data || '{}');
        const options = JSON.parse(el.dataset.options || '{}');

        new Chart(el.getContext('2d'), {
            type,
            data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                ...options,
            },
        });
    });
});
