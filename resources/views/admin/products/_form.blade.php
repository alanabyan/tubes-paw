{{-- Form bersama untuk tambah & ubah produk. Butuh: $product, $types. --}}
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-form.input name="name" label="Nama produk" :value="$product->name" required maxlength="255" placeholder="Contoh: Arabika Gayo Full Wash" />
    </div>

    <x-form.select
        name="type"
        label="Jenis kopi"
        :options="collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all()"
        :value="$product->type"
        required
    />

    <x-form.input name="origin" label="Asal" :value="$product->origin" required maxlength="255" placeholder="Contoh: Aceh Tengah, Aceh" />

    <x-form.input
        name="price_per_kg"
        label="Harga per kg"
        type="number"
        prefix="Rp"
        :value="$product->price_per_kg"
        required
        min="1"
        step="1"
        inputmode="numeric"
        hint="Setiap perubahan harga tercatat di riwayat harga. Pesanan yang sudah dibuat tidak ikut berubah."
    />

    <x-form.input
        name="min_order_kg"
        label="Minimal order"
        type="number"
        suffix="kg"
        :value="$product->min_order_kg"
        required
        min="50"
        step="1"
        inputmode="numeric"
        hint="Paling sedikit 50 kg."
    />

    <x-form.input
        name="min_stock_kg"
        label="Batas stok menipis"
        type="number"
        suffix="kg"
        :value="$product->min_stock_kg"
        required
        min="0"
        step="0.01"
        inputmode="decimal"
        hint="Alert muncul bila stok ≤ angka ini."
    />

    <div class="flex items-end sm:col-span-2">
        <x-form.checkbox name="is_active" label="Tampilkan di katalog" :checked="$product->is_active" hint="Matikan untuk menyembunyikan produk tanpa menghapusnya." />
    </div>
</div>
