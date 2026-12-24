/**
 * Unggah foto produk: pratinjau, dan foto dikecilkan di browser sebelum dikirim
 * supaya foto HP yang besar lolos batas unggah server (4 MB).
 * Tanpa JavaScript, file asli tetap terkirim dan diperiksa server.
 */
const MAX_SIDE = 1600;

const field = document.querySelector('[data-photo-upload]');
const input = field.querySelector('input[type="file"]');
const preview = field.querySelector('[data-photo-preview]');
const status = field.querySelector('[data-photo-status]');
const label = field.querySelector('[data-photo-label]');
const submitButton = input.form.querySelector('[type="submit"]');
const originalPreview = preview.innerHTML;
const originalStatus = status.textContent;
const originalLabel = label.textContent;

const shrink = async (file) => {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);

    const context = canvas.getContext('2d');
    context.fillStyle = 'white';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));

    return new File([blob], `${file.name.replace(/\.[^.]+$/, '')}.jpg`, { type: 'image/jpeg' });
};

input.addEventListener('change', async () => {
    const [file] = input.files;

    // Memilih "Batal" di jendela file mengosongkan pilihan: kembali ke foto semula.
    if (!file) {
        preview.innerHTML = originalPreview;
        status.textContent = originalStatus;
        label.textContent = originalLabel;

        return;
    }

    submitButton.disabled = true;
    status.textContent = 'Menyiapkan foto…';

    try {
        const smaller = await shrink(file);
        const files = new DataTransfer();
        files.items.add(smaller);
        input.files = files.files;

        const image = new Image();
        image.alt = '';
        image.src = URL.createObjectURL(smaller);
        preview.replaceChildren(image);
        status.textContent = `${file.name} siap. Foto tersimpan setelah Anda menekan simpan.`;
        label.textContent = 'Ganti foto';
    } catch {
        input.value = '';
        preview.innerHTML = originalPreview;
        status.textContent = 'Foto tidak bisa dibaca. Coba file JPG, PNG, atau WebP lain.';
        label.textContent = originalLabel;
    } finally {
        submitButton.disabled = false;
    }
});
