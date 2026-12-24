@php
    $directions = [App\Http\Requests\Admin\AdjustStockRequest::DIRECTION_OUT => 'Kurangi', App\Http\Requests\Admin\AdjustStockRequest::DIRECTION_IN => 'Tambah'];
    $selectedDirection = old('direction', App\Http\Requests\Admin\AdjustStockRequest::DIRECTION_OUT);
@endphp

<x-layouts.panel :title="'Stok: '.$product->name" :heading="$product->name" subtitle="Stok dan riwayat mutasi">
    <x-slot:back><a href="{{ route('admin.products.index') }}">Semua produk</a></x-slot:back>
    @if ($product->isLowStock())
        <x-slot:badge><span class="badge badge--rust">Menipis</span></x-slot:badge>
    @endif
    <x-slot:actions>
        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn--secondary btn--sm">Ubah data produk</a>
    </x-slot:actions>

    <dl class="stock-facts">
        <div>
            <dt>Stok fisik di gudang</dt>
            <dd class="stock-facts__value figure"><x-kg :value="$product->stock_kg" /></dd>
            <dd>Batas minimum <x-kg :value="$product->min_stock_kg" /></dd>
        </div>
        <div>
            <dt>Direservasi pesanan belum dibayar</dt>
            <dd class="stock-facts__value figure"><x-kg :value="$reservedKg" /></dd>
            <dd>Lepas otomatis bila pesanan kedaluwarsa</dd>
        </div>
        <div>
            <dt>Tersedia untuk dijual</dt>
            <dd class="stock-facts__value figure"><x-kg :value="$product->availableStockKg()" /></dd>
            <dd>Angka yang tampil di katalog</dd>
        </div>
    </dl>

    <div class="order-detail order-detail--task">
        <section aria-labelledby="movements-heading">
            <div class="order-section__head">
                <h2 id="movements-heading">Riwayat mutasi</h2>
            </div>

            @if ($movements->isEmpty())
                <p class="order-section__empty">Belum ada mutasi stok. Penjualan, restok, dan penyesuaian akan tercatat di sini.</p>
            @else
                <ul class="movement-list" data-stock-movements>
                    @foreach ($movements as $movement)
                        @php($isIncoming = (float) $movement->qty_kg > 0)
                        <li>
                            <strong>{{ $movement->type->label() }}</strong>
                            <span @class(['movement-list__qty figure', 'is-in' => $isIncoming])>{{ ($isIncoming ? '+' : '−').Illuminate\Support\Number::format(abs((float) $movement->qty_kg), maxPrecision: 2, locale: 'id') }} kg</span>
                            @if ($movement->note)
                                <span class="movement-list__note">{{ $movement->note }}</span>
                            @endif
                            <span class="movement-list__meta">{{ $movement->created_at->translatedFormat('j M Y, H.i') }}, {{ $movement->user?->name ?? 'Sistem' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-panel-pagination :paginator="$movements" />
        </section>

        <form method="POST" action="{{ route('admin.products.stock.adjust', $product) }}" class="order-action" novalidate>
            @csrf
            <h2>Sesuaikan stok</h2>
            <p>Untuk barang rusak atau selisih hitung fisik. Barang dari supplier dicatat lewat <a href="{{ route('admin.restocks.index') }}">Restok</a>.</p>

            <fieldset class="panel-choice">
                <legend class="field__label">Jenis</legend>
                @foreach ($directions as $value => $label)
                    <label class="option">
                        <input type="radio" name="direction" value="{{ $value }}" required @checked($selectedDirection === $value) class="option__radio">
                        <span class="option__title">{{ $label }}</span>
                    </label>
                @endforeach
                @error('direction')
                    <p class="field__error" role="alert">{{ $message }}</p>
                @enderror
            </fieldset>

            <x-site.field name="qty_kg" label="Jumlah" type="number" required min="0.01" step="0.01" inputmode="decimal">
                <span class="field__suffix">kg</span>
            </x-site.field>

            <x-site.field name="note" label="Alasan" required maxlength="255" placeholder="Contoh: 3 karung rusak" hint="Wajib diisi, tercatat di riwayat mutasi." />

            @if ($reservedKg > 0)
                <p class="order-action__note">{{ Illuminate\Support\Number::format($reservedKg, maxPrecision: 2, locale: 'id') }} kg sudah direservasi. Bila stok dikurangi sampai di bawah angka itu, pesanan yang nanti dibayar bisa perlu dikembalikan dananya.</p>
            @endif

            <button type="submit" class="btn btn--primary">Simpan penyesuaian</button>
        </form>
    </div>
</x-layouts.panel>
