<x-layouts.panel title="Produk">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-stone-600">Kelola produk biji kopi. Produk nonaktif tidak tampil di katalog, tetapi riwayatnya tetap tersimpan.</p>
        <a href="{{ route('admin.products.create') }}" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">
            + Tambah produk
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100">
        @if ($products->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada produk.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Produk</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Harga/kg</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Stok</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Min. order</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-kopi-100">
                        @foreach ($products as $product)
                            <tr @class(['text-stone-400' => ! $product->is_active])>
                                <td class="px-5 py-3">
                                    <div @class(['font-medium', 'text-stone-800' => $product->is_active])>{{ $product->name }}</div>
                                    <div class="text-xs text-stone-500">{{ $product->type->label() }} · {{ $product->origin }}</div>
                                </td>
                                <td class="px-5 py-3 text-right"><x-rupiah :value="$product->price_per_kg" /></td>
                                <td class="px-5 py-3 text-right">
                                    <x-kg :value="$product->stock_kg" :class="$product->isLowStock() ? 'font-medium text-red-600' : ''" />
                                </td>
                                <td class="px-5 py-3 text-right"><x-kg :value="$product->min_order_kg" /></td>
                                <td class="px-5 py-3">
                                    @if ($product->is_active)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.products.stock', $product) }}" class="rounded-lg px-3 py-1.5 text-xs font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-100">
                                            Stok
                                        </a>
                                        <a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg px-3 py-1.5 text-xs font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-100">
                                            Ubah
                                        </a>
                                        <form method="POST" action="{{ route('admin.products.toggle-active', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-medium text-stone-600 ring-1 ring-stone-200 transition hover:bg-stone-100">
                                                {{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{ $products->links() }}
</x-layouts.panel>
