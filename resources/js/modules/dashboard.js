import { Chart, ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend, LinearScale, Tooltip } from 'chart.js';
import { api } from './api';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend, LinearScale, Tooltip);

const COLORS = { CREATED: '#94a3b8', BOOKED: '#38bdf8', PICKED_UP: '#818cf8', IN_TRANSIT: '#2563eb', DELIVERED: '#10b981', CANCELLED: '#a1a1aa' };

export async function initDashboard() {
    const msg = document.getElementById('charts-error');
    try {
        const { data } = await api('/api/dashboard');

        const statuses = Object.keys(data.by_status);
        new Chart(document.getElementById('chart-status'), {
            type: 'doughnut',
            data: { labels: statuses, datasets: [{ data: Object.values(data.by_status), backgroundColor: statuses.map((s) => COLORS[s]) }] },
            options: { plugins: { legend: { position: 'bottom' } }, maintainAspectRatio: false },
        });

        new Chart(document.getElementById('chart-carrier'), {
            type: 'bar',
            data: { labels: Object.keys(data.by_carrier), datasets: [{ label: 'Shipments', data: Object.values(data.by_carrier), backgroundColor: '#6366f1', borderRadius: 4 }] },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, maintainAspectRatio: false },
        });
    } catch (e) {
        msg.textContent = `Charts could not be loaded: ${e.message}`;
        msg.classList.remove('hidden');
    }
}
