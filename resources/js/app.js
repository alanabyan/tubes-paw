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
        const qty = Number(qtyInput.value);
        output.textContent = qtyInput.value !== '' && qtyInput.checkValidity() ? rupiah.format(price * qty) : '–';
    };

    qtyInput.addEventListener('input', update);
    qtyInput.addEventListener('qty-checked', update);
    update();
});

/**
 * Cek jumlah kg langsung saat diketik, dengan pesan yang sama seperti server
 * (minimal order, stok tersedia, bilangan bulat). Server tetap memvalidasi ulang.
 *
 * <input type="number" min="50" max="925" data-qty-guard data-product-name="Arabika Gayo"
 *        data-qty-message="#qty-msg" data-qty-invalid-class="is-invalid" data-qty-invalid-target=".field__control">
 * <p id="qty-msg" data-hint="Bilangan bulat, 50–925 kg." data-error-class="field__error" data-hint-class="field__hint">…</p>
 */
const kg = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

const qtyProblem = (input) => {
    if (input.value.trim() === '') {
        return 'Jumlah wajib diisi.';
    }

    const qty = Number(input.value);
    const min = Number(input.min);
    const max = input.max === '' ? Infinity : Number(input.max);
    const name = input.dataset.productName ?? 'produk ini';

    if (!Number.isInteger(qty)) {
        return 'Jumlah harus bilangan bulat (kg).';
    }

    if (qty < min) {
        return `Minimal order ${name} adalah ${kg.format(min)} kg.`;
    }

    if (qty > max) {
        return `Stok ${name} yang tersedia tinggal ${kg.format(max)} kg.`;
    }

    return '';
};

document.querySelectorAll('[data-qty-guard]').forEach((input) => {
    const message = document.querySelector(input.dataset.qtyMessage);
    const invalidTarget = input.dataset.qtyInvalidTarget ? input.closest(input.dataset.qtyInvalidTarget) : input;
    const invalidClasses = (input.dataset.qtyInvalidClass ?? '').split(' ').filter(Boolean);
    const originalText = message?.dataset.hint ?? message?.textContent.trim() ?? '';
    const originalHidden = message?.hidden ?? false;
    let touched = input.getAttribute('aria-invalid') === 'true';

    const render = () => {
        const problem = qtyProblem(input);
        input.setCustomValidity(problem);

        const showProblem = problem !== '' && touched;
        if (showProblem) {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
        invalidClasses.forEach((name) => invalidTarget?.classList.toggle(name, showProblem));

        if (!message) {
            return;
        }

        if (showProblem) {
            message.textContent = problem;
            message.hidden = false;
        } else if (touched) {
            message.textContent = originalText;
            message.hidden = originalHidden || originalText === '';
        }

        if (message.dataset.errorClass) {
            message.classList.toggle(message.dataset.errorClass, showProblem);
        }

        if (message.dataset.hintClass) {
            message.classList.toggle(message.dataset.hintClass, !showProblem);
        }
    };

    input.addEventListener('input', () => {
        touched = true;
        render();
        input.dispatchEvent(new Event('qty-checked'));
    });
    input.addEventListener('invalid', () => {
        touched = true;
        render();
    });

    render();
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

/**
 * Tombol lihat atau sembunyikan password. Tersembunyi tanpa JavaScript, dan password
 * disembunyikan lagi sebelum form dikirim supaya browser tetap mengenalinya sebagai password.
 *
 * <button type="button" data-password-toggle="password" aria-label="Lihat password" hidden><svg>…</svg></button>
 */
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);

    if (!input) {
        return;
    }

    const show = (visible) => {
        input.type = visible ? 'text' : 'password';
        button.classList.toggle('is-visible', visible);
        button.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Lihat password');
    };

    button.hidden = false;
    button.addEventListener('click', () => show(input.type === 'password'));
    input.form?.addEventListener('submit', () => show(false));
});

// Daftar harga: foto produk muncul dan mengikuti kursor saat baris disorot (hanya perangkat dengan mouse).
const rowPreviewList = document.querySelector('[data-row-preview]');

if (rowPreviewList && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const preview = document.createElement('img');
    preview.className = 'row-preview';
    preview.alt = '';
    preview.setAttribute('aria-hidden', 'true');
    document.body.append(preview);

    const PREVIEW_GAP = 16;
    const wideLayout = window.matchMedia('(min-width: 60.01rem)');
    const target = { x: 0, y: 0 };
    const current = { x: 0, y: 0 };
    let frame = null;
    let activeRow = null;

    const place = () => {
        preview.style.transform = `translate3d(${current.x}px, ${current.y}px, 0)`;
    };

    const follow = () => {
        current.x += (target.x - current.x) * 0.18;
        current.y += (target.y - current.y) * 0.18;
        place();
        frame = Math.abs(target.x - current.x) + Math.abs(target.y - current.y) > 0.5 ? requestAnimationFrame(follow) : null;
    };

    // Muat semua foto sekali, saat kursor pertama kali masuk ke daftar.
    const loaded = new Map();
    const preload = (url) => {
        if (!loaded.has(url)) {
            const image = new Image();
            image.src = url;
            loaded.set(url, image.decode().catch(() => {}));
        }

        return loaded.get(url);
    };

    rowPreviewList.addEventListener('pointerenter', () => {
        rowPreviewList.querySelectorAll('[data-preview]').forEach((row) => preload(row.dataset.preview));
    }, { once: true });

    // Foto lama disembunyikan dulu; foto baris ini baru tampil setelah selesai dimuat,
    // jadi pratinjau tidak pernah memperlihatkan foto produk lain.
    const showPhotoOf = (row) => {
        const url = row.dataset.preview;
        preview.classList.remove('is-visible');

        preload(url).then(() => {
            if (activeRow !== row) {
                return;
            }
            preview.src = url;
            preview.classList.add('is-visible');
        });
    };

    const hide = () => {
        activeRow = null;
        preview.classList.remove('is-visible');
    };

    rowPreviewList.addEventListener('pointermove', (event) => {
        const row = event.target.closest('[data-preview]');

        if (!row) {
            hide();

            return;
        }

        // Foto hanya bergerak di ruang sebelah kiri kolom harga, jadi harga dan tombol Tambah tidak pernah tertutup.
        // Di layar sempit (harga pindah ke bawah nama) pratinjau tidak dipakai.
        const stop = row.querySelector('[data-preview-stop]');
        const rowBox = row.getBoundingClientRect();
        const half = preview.offsetWidth / 2;
        const minX = rowBox.left + half;
        const stopLeft = stop ? (stop.firstElementChild ?? stop).getBoundingClientRect().left : rowBox.right;
        const maxX = stopLeft - PREVIEW_GAP - half;

        if (!wideLayout.matches || maxX < minX) {
            hide();

            return;
        }

        target.x = Math.min(maxX, Math.max(minX, event.clientX));
        target.y = event.clientY;

        if (row !== activeRow) {
            // Baris baru: foto langsung muncul di posisi kursor, tidak meluncur dari baris sebelumnya.
            if (!activeRow) {
                current.x = target.x;
                current.y = target.y;
                place();
            }
            activeRow = row;
            showPhotoOf(row);
        }

        if (reduceMotion.matches) {
            current.x = target.x;
            current.y = target.y;
            place();
        } else if (!frame) {
            frame = requestAnimationFrame(follow);
        }
    });

    rowPreviewList.addEventListener('pointerleave', hide);
    window.addEventListener('scroll', hide, { passive: true });
}

// Panel di layar sempit: menu dan tab bisa digeser ke samping, jadi yang aktif digulir ke tempat yang terlihat.
document.querySelectorAll('[data-panel-nav], [data-scroll-tabs]').forEach((strip) => {
    const activeLink = strip.querySelector('[aria-current="page"]');

    if (activeLink) {
        strip.scrollLeft = activeLink.offsetLeft - (strip.clientWidth - activeLink.offsetWidth) / 2;
    }
});

// Peta checkout (Leaflet) hanya dimuat di halaman yang membutuhkannya.
if (document.querySelector('[data-delivery-panel]')) {
    import('./checkout-map.js');
}

// Peta lacak pengiriman (Leaflet) hanya di halaman lacak pesanan.
if (document.querySelector('[data-tracking-map]')) {
    import('./tracking-map.js');
}

// Grafik penjualan (Chart.js) hanya dimuat di dashboard owner.
if (document.querySelector('[data-sales-chart]')) {
    import('./sales-chart.js');
}

// Unggah foto hanya di form produk admin.
if (document.querySelector('[data-photo-upload]')) {
    import('./photo-upload.js');
}

// Halaman pesanan: cek status bayar berkala, muat ulang begitu status berubah (mis. lunas).
const paymentWatch = document.querySelector('[data-payment-watch]');

if (paymentWatch) {
    const POLL_MS = 5000;
    const { statusUrl, currentStatus, expiresAt } = paymentWatch.dataset;
    let timer = null;
    let checking = false;

    const check = async () => {
        if (checking || document.hidden) {
            return;
        }

        checking = true;

        try {
            const response = await fetch(statusUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });

            if (response.ok) {
                const { status } = await response.json();

                if (status !== currentStatus) {
                    window.location.reload();

                    return;
                }
            }
        } catch {
            // Koneksi putus sebentar: coba lagi di putaran berikutnya.
        } finally {
            checking = false;
        }
    };

    const start = () => {
        clearInterval(timer);
        timer = setInterval(check, POLL_MS);
    };

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearInterval(timer);
        } else {
            check();
            start();
        }
    });

    start();

    // Saat batas waktu bayar lewat, tampilkan keadaan kedaluwarsa tanpa harus dimuat ulang manual.
    const msUntilExpiry = new Date(expiresAt).getTime() - Date.now();

    if (msUntilExpiry > 0 && msUntilExpiry < 2 ** 31) {
        setTimeout(() => window.location.reload(), msUntilExpiry + 1000);
    }
}

/**
 * Keranjang: jumlah tersimpan otomatis 600 ms setelah berhenti mengetik, atau langsung saat
 * Enter ditekan atau kolom ditinggalkan. Tombol "Ubah" disembunyikan; tanpa JavaScript
 * form biasa tetap jalan. Klik "Lanjut ke checkout" menunggu penyimpanan yang masih berjalan.
 *
 * <div data-cart data-has-problem="0">
 *   <form data-cart-autosave data-saved-qty="60"> <input name="qty_kg" data-qty-guard> … </form>
 *   <p data-cart-line-subtotal><span>Rp 9.900.000</span></p>
 *   <span data-cart-total><span>Rp 9.900.000</span></span>
 *   <a data-cart-checkout href="/checkout">
 * </div>
 */
const cart = document.querySelector('[data-cart]');

if (cart) {
    const pending = new Set();
    const savers = [];
    const total = cart.querySelector('[data-cart-total]');
    const hadProblem = cart.dataset.hasProblem === '1';
    const formatKg = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    cart.querySelectorAll('[data-cart-autosave]').forEach((form) => {
        const input = form.querySelector('input[name="qty_kg"]');
        const button = form.querySelector('[data-cart-save-button]');
        const status = form.querySelector('[data-cart-save-status]');
        const error = document.querySelector(input.dataset.qtyMessage);
        const subtotal = form.closest('li')?.querySelector('[data-cart-line-subtotal]');
        let timer = null;
        let controller = null;
        let inflight = null;
        let failed = false;

        if (button) {
            button.hidden = true;
        }

        const showStatus = (text) => {
            status.textContent = text;
            status.hidden = text === '';
        };

        const showError = (text) => {
            error.textContent = text;
            error.hidden = false;
            input.setAttribute('aria-invalid', 'true');
        };

        const save = () => {
            clearTimeout(timer);
            timer = null;

            if (!input.checkValidity()) {
                return Promise.resolve(false);
            }

            if (input.value === form.dataset.savedQty) {
                return Promise.resolve(!failed);
            }

            if (inflight && inflight.qty === input.value) {
                return inflight.request;
            }

            controller?.abort();
            controller = new AbortController();
            showStatus('Menyimpan…');

            const request = fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
                signal: controller.signal,
            })
                .then(async (response) => {
                    if (response.status === 419) {
                        window.location.reload();

                        return false;
                    }

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        failed = true;
                        showError(data.errors?.qty_kg?.[0] ?? 'Jumlah belum bisa disimpan. Coba lagi.');
                        showStatus(`Jumlah di keranjang tetap ${formatKg.format(Number(form.dataset.savedQty))} kg.`);

                        return false;
                    }

                    failed = false;
                    form.dataset.savedQty = String(data.qty_kg);
                    form.querySelector('[data-cart-kept-note]')?.remove();

                    if (subtotal?.firstElementChild) {
                        subtotal.firstElementChild.textContent = data.subtotal;
                    }

                    if (total?.firstElementChild) {
                        total.firstElementChild.textContent = data.total;
                    }

                    showStatus('Tersimpan.');

                    if (data.has_problem !== hadProblem) {
                        window.location.reload();
                    }

                    return true;
                })
                .catch((exception) => {
                    if (exception.name === 'AbortError') {
                        return false;
                    }

                    failed = true;
                    showStatus('Koneksi terputus. Jumlah belum tersimpan.');

                    return false;
                })
                .finally(() => {
                    pending.delete(request);

                    if (inflight?.request === request) {
                        inflight = null;
                    }
                });

            pending.add(request);
            inflight = { qty: input.value, request };

            return request;
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            showStatus('');

            if (input.checkValidity()) {
                timer = setTimeout(save, 600);
            }
        });
        input.addEventListener('change', save);
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            if (input.reportValidity()) {
                save();
            }
        });

        // Tombol − dan + (per 10 kg): mengubah angka di kolom, lalu autosave di atas yang menyimpan.
        const steppers = form.querySelectorAll('[data-qty-step]');
        const limits = () => ({ min: Number(input.min), max: input.max === '' ? Infinity : Number(input.max) });
        const syncSteppers = () => {
            const { min, max } = limits();
            const qty = Number(input.value);
            steppers.forEach((stepper) => {
                stepper.disabled = Number(stepper.dataset.qtyStep) < 0 ? !(qty > min) : !(qty < max);
            });
        };

        steppers.forEach((stepper) => {
            stepper.hidden = false;
            stepper.addEventListener('click', () => {
                const { min, max } = limits();
                const current = Number.isFinite(Number(input.value)) && input.value !== '' ? Number(input.value) : min;
                input.value = String(Math.max(min, Math.min(max, current + Number(stepper.dataset.qtyStep))));
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
        input.addEventListener('input', syncSteppers);
        syncSteppers();

        savers.push(save);
    });

    cart.querySelector('[data-cart-checkout]')?.addEventListener('click', async (event) => {
        event.preventDefault();
        const link = event.currentTarget;
        link.setAttribute('aria-busy', 'true');

        const results = await Promise.all([...savers.map((save) => save()), ...pending]);

        link.removeAttribute('aria-busy');

        if (results.every((result) => result !== false)) {
            window.location.href = link.href;
        }
    });
}

if (document.querySelector('[data-price-form]')) {
    import('./price-form.js');
}

/**
 * Halaman Restok: catatan stok di bawah pilihan produk mengikuti produk yang dipilih.
 */
document.querySelector('[data-stock-select]')?.addEventListener('change', ({ currentTarget }) => {
    document.querySelector('[data-stock-note-output]').textContent = currentTarget.selectedOptions[0].dataset.stockNote;
});

if (document.querySelector('[data-product-picker]')) {
    import('./product-picker.js');
}
