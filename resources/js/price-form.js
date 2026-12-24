/**
 * Halaman Harga: titik ribuan muncul saat mengetik, tombol Simpan menonjol hanya di baris
 * yang harganya berubah, dan browser memperingatkan bila ada perubahan yang belum disimpan.
 */
const rows = [...document.querySelectorAll('[data-price-form]')].map((form) => ({
    form,
    input: form.querySelector('[data-current-price]'),
    button: form.querySelector('button[type="submit"]'),
}));

const isChanged = ({ input }) => input.value.trim() !== input.dataset.currentPrice;

const groupThousands = (input) => {
    // Karakter selain angka dan titik dibiarkan, supaya server yang menolaknya dengan pesan.
    if (!/^[\d.]+$/.test(input.value)) {
        return;
    }

    const digitsAfterCaret = input.value.slice(input.selectionEnd).replaceAll('.', '').length;
    const formatted = input.value
        .replaceAll('.', '')
        .replace(/^0+(?=\d)/, '')
        .replace(/\B(?=(\d{3})+$)/g, '.');

    if (formatted === input.value) {
        return;
    }

    let caret = formatted.length;
    for (let remaining = digitsAfterCaret; remaining > 0 && caret > 0; caret -= 1) {
        if (formatted[caret - 1] !== '.') {
            remaining -= 1;
        }
    }

    input.value = formatted;
    input.setSelectionRange(caret, caret);
};

const showState = (row) => {
    const changed = isChanged(row);
    row.button.classList.toggle('btn--primary', changed);
    row.button.classList.toggle('btn--secondary', !changed);
};

let submittingRow = null;

rows.forEach((row) => {
    showState(row);
    row.input.addEventListener('input', () => {
        groupThousands(row.input);
        showState(row);
    });
    row.form.addEventListener('submit', () => {
        submittingRow = row;
    });
});

if (rows.length > 0) {
    window.addEventListener('beforeunload', (event) => {
        if (rows.some((row) => row !== submittingRow && isChanged(row))) {
            event.preventDefault();
        }
        submittingRow = null;
    });
    // Kembali lewat tombol Back: browser bisa mengisi ulang kolom dengan angka lama.
    window.addEventListener('pageshow', () => rows.forEach(showState));
}
