/**
 * Peta titik antar + hitung ongkir Lalamove di halaman checkout (PRD C3, C4).
 *
 * Dimuat terpisah dari app.js hanya bila halaman punya [data-delivery-panel].
 * Ongkir yang tampil di sini hanya perkiraan untuk pelanggan; server menghitung
 * ulang saat pesanan dibuat dan menolak bila totalnya berbeda.
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

// Ikon bawaan (L.Icon.Default) menebak folder gambar dari CSS dan menempelkannya
// di depan URL, sehingga rusak bila dibundel Vite. Pakai ikon eksplisit saja.
const pinIcon = L.icon({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    tooltipAnchor: [16, -28],
    shadowSize: [41, 41],
});

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

const panel = document.querySelector('[data-delivery-panel]');
const form = panel.closest('form');
const radios = form.querySelectorAll('input[name="delivery_type"]');
const latInput = panel.querySelector('[data-dropoff-lat]');
const lngInput = panel.querySelector('[data-dropoff-lng]');
const addressInput = panel.querySelector('[data-dropoff-address]');
const statusOutput = panel.querySelector('[data-quote-status]');
const expectedTotal = form.querySelector('[data-expected-total]');
const feeOutput = form.querySelector('[data-fee-output]');
const totalOutput = form.querySelector('[data-total-output]');
const submitButton = form.querySelector('[data-checkout-submit]');
const csrfToken = form.querySelector('input[name="_token"]').value;
const subtotal = Number(expectedTotal.dataset.subtotal);

let map = null;
let marker = null;
let quoteTimer = null;
let quoteRequest = null;
let hasValidQuote = false;

const isDelivery = () => form.querySelector('input[name="delivery_type"]:checked')?.value === 'delivery';

function setStatus(message, tone) {
    statusOutput.textContent = message;
    statusOutput.className = 'rounded-lg px-3 py-2 text-sm ' + {
        info: 'bg-kopi-50 text-kopi-900',
        success: 'bg-emerald-50 text-emerald-800',
        error: 'bg-red-50 text-red-700',
    }[tone];
}

function showTotals(fee) {
    feeOutput.textContent = rupiah.format(fee);
    totalOutput.textContent = rupiah.format(subtotal + fee);
    expectedTotal.value = String(subtotal + fee);
}

function refreshSubmit() {
    submitButton.disabled = isDelivery() && !hasValidQuote;
}

function ensureMap() {
    if (map) {
        map.invalidateSize();

        return;
    }

    const start = latInput.value && lngInput.value
        ? [Number(latInput.value), Number(lngInput.value)]
        : [Number(panel.dataset.warehouseLat), Number(panel.dataset.warehouseLng)];

    map = L.map(panel.querySelector('[data-delivery-map]')).setView(start, 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    map.on('click', (event) => setPoint(event.latlng));

    if (latInput.value && lngInput.value) {
        setPoint(L.latLng(start), { pan: false });
    }
}

function setPoint(latlng, { pan = true } = {}) {
    if (!marker) {
        marker = L.marker(latlng, { icon: pinIcon, draggable: true, keyboard: true, title: 'Titik antar' }).addTo(map);
        marker.on('dragend', () => setPoint(marker.getLatLng(), { pan: false }));
    } else {
        marker.setLatLng(latlng);
    }

    if (pan) {
        map.panTo(latlng);
    }

    latInput.value = latlng.lat.toFixed(7);
    lngInput.value = latlng.lng.toFixed(7);

    hasValidQuote = false;
    refreshSubmit();
    setStatus('Menghitung ongkir…', 'info');

    clearTimeout(quoteTimer);
    quoteTimer = setTimeout(requestQuote, 400);
}

async function requestQuote() {
    quoteRequest?.abort();
    quoteRequest = new AbortController();

    try {
        const response = await fetch(panel.dataset.quoteUrl, {
            method: 'POST',
            signal: quoteRequest.signal,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({
                dropoff_lat: latInput.value,
                dropoff_lng: lngInput.value,
                dropoff_address: addressInput.value,
            }),
        });

        const data = await response.json().catch(() => ({}));

        if (response.status === 429) {
            throw new Error('Terlalu sering menghitung ongkir. Tunggu sebentar lalu geser penanda lagi.');
        }

        if (!response.ok) {
            throw new Error(data.message ?? 'Ongkir belum bisa dihitung. Coba lagi.');
        }

        hasValidQuote = true;
        showTotals(data.fee);
        setStatus(`Ongkir ${rupiah.format(data.fee)} · ${data.vehicle}`, 'success');
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }

        hasValidQuote = false;
        showTotals(0);
        setStatus(error.message, 'error');
    } finally {
        refreshSubmit();
    }
}

function onTypeChange() {
    panel.classList.toggle('hidden', !isDelivery());

    if (isDelivery()) {
        ensureMap();

        if (!marker) {
            setStatus('Tandai titik antar di peta untuk menghitung ongkir.', 'info');
        }
    } else {
        showTotals(0);
    }

    refreshSubmit();
}

panel.querySelector('[data-locate-me]').addEventListener('click', () => {
    if (!navigator.geolocation) {
        setStatus('Browser ini tidak mendukung deteksi lokasi. Klik titik di peta secara manual.', 'error');

        return;
    }

    setStatus('Mencari lokasi Anda…', 'info');
    navigator.geolocation.getCurrentPosition(
        (position) => {
            map.setView([position.coords.latitude, position.coords.longitude], 16);
            setPoint(L.latLng(position.coords.latitude, position.coords.longitude), { pan: false });
        },
        () => setStatus('Lokasi tidak bisa dideteksi. Izinkan akses lokasi atau klik titik di peta.', 'error'),
        { enableHighAccuracy: true, timeout: 10000 },
    );
});

radios.forEach((radio) => radio.addEventListener('change', onTypeChange));
onTypeChange();
