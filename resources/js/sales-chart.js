/**
 * Grafik penjualan dashboard owner (PRD O2) dengan Chart.js.
 *
 * Satu seri: batang cokelat, kelompok berjalan (hari/minggu/bulan ini) keemasan.
 * Warna diambil dari token CSS. Angka lengkap juga ada di tabel di bawah grafik.
 */
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const canvas = document.querySelector('[data-sales-chart]');
const { buckets } = JSON.parse(document.querySelector('[data-sales-data]').textContent);

const styles = getComputedStyle(canvas);
const token = (name) => styles.getPropertyValue(name).trim();
const ink = token('--color-ink');

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const kg = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

Chart.defaults.font.family = styles.fontFamily;
Chart.defaults.font.size = 12;
Chart.defaults.color = ink;

const lastIndex = buckets.length - 1;

// Huruf kanvas tidak digambar ulang saat font selesai dimuat, jadi tunggu dulu.
document.fonts.ready.then(() => new Chart(canvas, {
    type: 'bar',
    data: {
        labels: buckets.map((bucket) => bucket.label),
        datasets: [{
            data: buckets.map((bucket) => bucket.revenue),
            backgroundColor: buckets.map((_, index) => token(index === lastIndex ? '--color-brand' : '--color-brown')),
            hoverBackgroundColor: ink,
            borderRadius: 4,
            borderSkipped: 'start',
            maxBarThickness: 40,
            categoryPercentage: 0.9,
            barPercentage: 0.8,
        }],
    },
    options: {
        maintainAspectRatio: false,
        animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 300 },
        interaction: { mode: 'index', intersect: false },
        scales: {
            x: { grid: { display: false }, border: { color: ink }, ticks: { maxRotation: 0, autoSkipPadding: 16 } },
            y: {
                beginAtZero: true,
                grid: { color: token('--color-hairline'), drawTicks: false },
                border: { display: false },
                ticks: { maxTicksLimit: 5, padding: 12, callback: (value) => (value === 0 ? '0' : compact.format(value)) },
            },
        },
        plugins: {
            tooltip: {
                backgroundColor: token('--color-dark'),
                padding: 12,
                cornerRadius: 10,
                displayColors: false,
                callbacks: {
                    label: ({ dataIndex }) => {
                        const bucket = buckets[dataIndex];

                        return [rupiah.format(bucket.revenue), `${kg.format(bucket.kg)} kg, ${bucket.orders} pesanan`];
                    },
                },
            },
        },
    },
}));
