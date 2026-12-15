<x-layouts.panel title="Ajukan restok">
    <a href="{{ route('admin.restocks.index') }}" class="text-sm text-kopi-700 hover:underline">&larr; Kembali ke daftar restok</a>

    @if ($suppliers->isEmpty())
        <p class="max-w-2xl rounded-2xl bg-amber-50 p-5 text-sm text-amber-900 ring-1 ring-amber-200">
            Belum ada supplier. <a href="{{ route('admin.suppliers.create') }}" class="font-medium underline">Tambah supplier</a> dulu sebelum mengajukan restok.
        </p>
    @else
        <form method="POST" action="{{ route('admin.restocks.store') }}" class="flex max-w-2xl flex-col gap-6 rounded-2xl bg-white p-6 ring-1 ring-kopi-100" novalidate>
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-form.select
                        name="product_id"
                        label="Produk"
                        :options="$products->mapWithKeys(fn ($product) => [
                            $product->id => $product->name.' (stok '.Illuminate\Support\Number::format((float) $product->stock_kg, maxPrecision: 2, locale: 'id').' kg'.($product->isLowStock() ? ', menipis' : '').')',
                        ])->all()"
                        :value="$selectedProductId"
                        required
                    />
                </div>

                <x-form.select
                    name="supplier_id"
                    label="Supplier"
                    :options="$suppliers->pluck('name', 'id')->all()"
                    required
                />

                <x-form.input
                    name="requested_kg"
                    label="Jumlah"
                    type="number"
                    suffix="kg"
                    required
                    min="0.01"
                    step="0.01"
                    inputmode="decimal"
                    placeholder="Contoh: 500"
                />
            </div>

            <p class="rounded-lg bg-kopi-50 px-3 py-2 text-xs text-stone-600">
                Pengajuan dikirim ke owner untuk disetujui. Stok baru bertambah setelah barang datang dan penerimaannya dicatat di halaman Restok.
            </p>

            <div class="flex gap-3">
                <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Kirim pengajuan</button>
                <a href="{{ route('admin.restocks.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100">Batal</a>
            </div>
        </form>
    @endif
</x-layouts.panel>
