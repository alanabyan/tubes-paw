{{-- Form bersama untuk tambah & ubah produk. Butuh: $product, $types. --}}
@php($selectedType = old('type', $product->type?->value))

<fieldset class="panel-form__group">
    <legend>Data kopi</legend>
    <div class="panel-form__wide">
        <x-site.field name="name" label="Nama produk" :value="$product->name" required maxlength="255" placeholder="Contoh: Arabika Gayo Full Wash" />
    </div>

    <div class="field">
        <label for="type" class="field__label">Jenis kopi</label>
        <div @class(['field__control', 'is-invalid' => $errors->has('type')])>
            <select id="type" name="type" class="field__input" required @error('type') aria-invalid="true" aria-describedby="type-desc" @enderror>
                <option value="" @selected(! $selectedType)>Pilih jenis</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected($selectedType === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        @error('type')
            <p id="type-desc" class="field__error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <x-site.field name="origin" label="Asal" :value="$product->origin" required maxlength="255" placeholder="Contoh: Aceh Tengah, Aceh" />
</fieldset>

<fieldset class="panel-form__photo" data-photo-upload>
    <legend>Foto</legend>
    <span class="panel-form__preview" data-photo-preview>
        @if ($product->thumbnailUrl())
            <img src="{{ $product->thumbnailUrl() }}" alt="Foto {{ $product->name }} sekarang">
        @else
            <x-panel-icon name="coffee" />
        @endif
    </span>
    <div>
        <label class="btn btn--secondary btn--sm photo-button">
            <span data-photo-label>{{ $product->thumbnailUrl() ? 'Ganti foto' : 'Pilih foto' }}</span>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-desc" @error('photo') aria-invalid="true" @enderror>
        </label>
        <p id="photo-desc">
            @error('photo')
                <span class="field__error" role="alert" data-photo-status>{{ $message }}</span>
            @else
                <span class="field__hint" role="status" data-photo-status>JPG, PNG, atau WebP. Foto dipotong persegi dari tengah.</span>
            @enderror
        </p>
    </div>
</fieldset>

<fieldset class="panel-form__group">
    <legend>Harga dan batas</legend>
    <div class="panel-form__wide">
        <x-site.field name="price_per_kg" label="Harga per kg" type="number" :value="$product->price_per_kg" required min="1" step="1" inputmode="numeric" hint="Perubahan harga tercatat di riwayat. Pesanan yang sudah dibuat tidak ikut berubah.">
            <span class="field__prefix" aria-hidden="true">Rp</span>
        </x-site.field>
    </div>

    <x-site.field name="min_order_kg" label="Minimal order" type="number" :value="$product->min_order_kg" required min="50" step="1" inputmode="numeric" hint="Paling sedikit 50 kg.">
        <span class="field__suffix">kg</span>
    </x-site.field>

    <x-site.field name="min_stock_kg" label="Batas stok menipis" type="number" :value="(float) $product->min_stock_kg" required min="0" step="0.01" inputmode="decimal" hint="Peringatan muncul saat stok mencapai angka ini.">
        <span class="field__suffix">kg</span>
    </x-site.field>
</fieldset>

<label class="panel-check">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))>
    <span>
        <span class="panel-check__label">Tampilkan di katalog</span>
        <span class="field__hint">Matikan untuk menyembunyikan produk tanpa menghapus riwayatnya.</span>
    </span>
</label>
