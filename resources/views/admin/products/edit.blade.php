<x-layouts.panel :title="'Ubah: '.$product->name">
    <a href="{{ route('admin.products.index') }}" class="text-sm text-kopi-700 hover:underline">&larr; Kembali ke daftar produk</a>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <form method="POST" action="{{ route('admin.products.update', $product) }}" class="flex flex-col gap-6 rounded-2xl bg-white p-6 ring-1 ring-kopi-100" novalidate>
            @csrf
            @method('PUT')

            @include('admin.products._form')

            <div class="flex gap-3">
                <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Simpan perubahan</button>
                <a href="{{ route('admin.products.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100">Batal</a>
            </div>
        </form>

        <aside class="flex flex-col gap-4">
            <section class="rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                <h2 class="text-sm font-semibold text-kopi-900">Stok saat ini</h2>
                <p class="mt-1 text-2xl font-semibold"><x-kg :value="$product->stock_kg" /></p>
                <p class="mt-1 text-xs text-stone-500">Stok tidak diubah dari form ini.</p>
                <a href="{{ route('admin.products.stock', $product) }}" class="mt-3 inline-block text-sm font-medium text-kopi-800 hover:underline">Riwayat &amp; penyesuaian stok &rarr;</a>
            </section>

            <section class="rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                <h2 class="text-sm font-semibold text-kopi-900">Riwayat harga</h2>
                @if ($priceHistory->isEmpty())
                    <p class="mt-2 text-sm text-stone-500">Belum ada riwayat.</p>
                @else
                    <ol class="mt-3 flex flex-col gap-3">
                        @foreach ($priceHistory as $price)
                            <li class="flex items-start justify-between gap-3 text-sm">
                                <div>
                                    <x-rupiah :value="$price->price_per_kg" class="font-medium" />
                                    <div class="text-xs text-stone-500">
                                        {{ $price->effective_from->translatedFormat('j M Y H:i') }}
                                        @if ($price->changedBy) · {{ $price->changedBy->name }} @endif
                                    </div>
                                </div>
                                @if ($price->effective_to === null)
                                    <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Berlaku</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.panel>
