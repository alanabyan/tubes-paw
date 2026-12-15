/**
 * Perkiraan subtotal di halaman detail produk.
 *
 * <form data-subtotal-form data-price="165000">
 *   <input data-subtotal-qty>
 *   <span data-subtotal-output></span>
 * </form>
 */
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

document.querySelectorAll('[data-subtotal-form]').forEach((form) => {
    const price = Number(form.dataset.price);
    const qtyInput = form.querySelector('[data-subtotal-qty]');
    const output = form.querySelector('[data-subtotal-output]');

    if (!qtyInput || !output) {
        return;
    }

    const update = () => {
        const qty = Math.floor(Number(qtyInput.value));
        output.textContent = qty > 0 ? rupiah.format(price * qty) : '–';
    };

    qtyInput.addEventListener('input', update);
});

/**
 * Tombol salin, misalnya nomor Virtual Account.
 *
 * <button data-copy="8808123456" data-copied-label="Tersalin">Salin</button>
 */
document.querySelectorAll('[data-copy]').forEach((button) => {
    const originalLabel = button.textContent;

    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            button.textContent = button.dataset.copiedLabel ?? 'Tersalin';
            setTimeout(() => {
                button.textContent = originalLabel;
            }, 2000);
        } catch {
            // Clipboard tidak tersedia (mis. bukan HTTPS); pengguna masih bisa menyalin manual.
        }
    });
});

// Peta checkout (Leaflet) hanya dimuat di halaman yang membutuhkannya.
if (document.querySelector('[data-delivery-panel]')) {
    import('./checkout-map.js');
}

// Grafik penjualan (Chart.js) hanya dimuat di dashboard owner.
if (document.querySelector('[data-sales-chart]')) {
    import('./sales-chart.js');
}
