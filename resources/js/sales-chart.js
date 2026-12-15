/**
 * Grafik penjualan dashboard owner (PRD O2) dengan Chart.js.
 *
 * Satu seri per grafik, jadi satu warna (slot 1). Grid dan sumbu dibuat samar,
 * batang tipis dengan ujung membulat 4px, tooltip saat hover/fokus. Angka
 * lengkap juga tersedia di tabel "Lihat sebagai tabel".
 */
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const SERIES = '#257de0';
const SERIES_HOVER = '#1b64be';
const GRID = '#e7e7e7';
const AXIS = '#c2c2c2';
const INK_SECONDARY = '#666666';

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const compactRupiah = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const kg = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.color = INK_SECONDARY;

const data = JSON.parse(document.querySelector('[data-sales-data]').textContent);

const tooltip = {
    backgroundColor: '#191919',
    padding: 10,
    cornerRadius: 6,
    displayColors: false,
};

const bar = {
    backgroundColor: SERIES,
    hoverBackgroundColor: SERIES_HOVER,
    borderRadius: 4,
    borderSkipped: 'start',
    maxBarThickness: 28,
};

const revenueCanvas = document.querySelector('[data-sales-chart="revenue"]');

if (revenueCanvas) {
    new Chart(revenueCanvas, {
        type: 'bar',
        data: {
            labels: data.buckets.map((bucket) => bucket.label),
            datasets: [{ ...bar, label: 'Omzet', data: data.buckets.map((bucket) => bucket.revenue) }],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, border: { color: AXIS }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                y: {
                    beginAtZero: true,
                    grid: { color: GRID },
                    border: { display: false },
                    ticks: { maxTicksLimit: 5, callback: (value) => `Rp ${compactRupiah.format(value)}` },
                },
            },
            plugins: {
                tooltip: {
                    ...tooltip,
                    callbacks: {
                        label: (context) => {
                            const bucket = data.buckets[context.dataIndex];

                            return [rupiah.format(bucket.revenue), `${kg.format(bucket.kg)} kg · ${bucket.orders} pesanan`];
                        },
                    },
                },
            },
        },
    });
}

const productCanvas = document.querySelector('[data-sales-chart="products"]');

if (productCanvas) {
    new Chart(productCanvas, {
        type: 'bar',
        data: {
            labels: data.products.map((product) => product.name),
            datasets: [{ ...bar, label: 'Terjual', data: data.products.map((product) => product.kg) }],
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false, axis: 'y' },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: GRID },
                    border: { display: false },
                    ticks: { maxTicksLimit: 4, callback: (value) => `${kg.format(value)} kg` },
                },
                y: { grid: { display: false }, border: { color: AXIS } },
            },
            plugins: {
                tooltip: {
                    ...tooltip,
                    callbacks: {
                        label: (context) => {
                            const product = data.products[context.dataIndex];

                            return [`${kg.format(product.kg)} kg`, rupiah.format(product.revenue)];
                        },
                    },
                },
            },
        },
    });
}
