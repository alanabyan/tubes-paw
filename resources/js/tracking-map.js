/**
 * Peta halaman lacak pengiriman (desain Figma P6).
 *
 * Menampilkan gudang, alamat tujuan dan posisi kurir terakhir dari webhook Lalamove.
 * Garis hanya penghubung lurus antartitik, bukan rute jalan yang ditempuh driver.
 * Dimuat terpisah dari app.js hanya bila halaman punya [data-tracking-map].
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const AUTO_REFRESH_MS = 60_000;

const container = document.querySelector('[data-tracking-map]');
const { dataset } = container;

const point = (lat, lng) => (lat && lng ? L.latLng(Number(lat), Number(lng)) : null);
const warehouse = point(dataset.warehouseLat, dataset.warehouseLng);
const dropoff = point(dataset.dropoffLat, dataset.dropoffLng);
const driver = point(dataset.driverLat, dataset.driverLng);

const markerIcon = (src, modifier = '') => L.divIcon({
    className: `track-marker ${modifier}`.trim(),
    html: `<img src="${src}" alt="" width="24" height="24">`,
    iconSize: [44, 44],
    iconAnchor: [22, 22],
    tooltipAnchor: [0, -24],
});

// Di peta sempit penanda berdekatan, jadi label baru muncul saat penanda disentuh agar tidak bertumpuk.
const isNarrow = container.clientWidth < 480;

const addStop = (map, latlng, src, label, modifier) => L.marker(latlng, { icon: markerIcon(src, modifier), keyboard: false, title: label })
    .bindTooltip(label, { permanent: !isNarrow, direction: 'top', className: 'track-tag' })
    .addTo(map);

if (dropoff) {
    container.querySelector('.track-map__fallback')?.remove();

    const map = L.map(container, { scrollWheelZoom: false, zoomControl: true }).setView(dropoff, 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    const style = getComputedStyle(container);
    const travelled = style.getPropertyValue('--track-travelled').trim();
    const remaining = style.getPropertyValue('--track-remaining').trim();

    if (warehouse) {
        addStop(map, warehouse, dataset.iconStore, 'Fakoe Kopi');
    }

    addStop(map, dropoff, dataset.iconPin, 'Alamat tujuan');

    if (driver && warehouse) {
        L.polyline([warehouse, driver], { color: travelled, weight: 6, opacity: 0.9 }).addTo(map);
        L.polyline([driver, dropoff], { color: remaining, weight: 4, dashArray: '6 8' }).addTo(map);
    } else if (warehouse) {
        L.polyline([warehouse, dropoff], { color: remaining, weight: 4, dashArray: '6 8' }).addTo(map);
    }

    if (driver) {
        addStop(map, driver, dataset.iconCar, 'Kurir di sini', 'track-marker--driver');
    }

    const bounds = L.latLngBounds([warehouse, dropoff, driver].filter(Boolean));
    map.fitBounds(bounds, { padding: isNarrow ? [32, 32] : [56, 56], maxZoom: 16 });
}

// Data baru dari webhook Lalamove masuk di server; muat ulang berkala selama tab terlihat.
if ('autoRefresh' in dataset) {
    setInterval(() => {
        if (!document.hidden) {
            window.location.reload();
        }
    }, AUTO_REFRESH_MS);
}
