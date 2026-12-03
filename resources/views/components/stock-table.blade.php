@props(['products'])

{{-- Tabel stok semua produk (PRD A1 / O1). --}}
<section class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100">
    <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-kopi-100 px-5 py-4">
        <h2 class="font-semibold text-kopi-900">Stok produk</h2>
        <p class="text-sm text-stone-500">
            {{ $products->count() }} produk ·
            <span @class(['font-medium text-red-600' => $products->contains->isLowStock()])>
                {{ $products->filter->isLowStock()->count() }} menipis
            </span>
        </p>
    </div>

    @if ($products->isEmpty())
        <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada produk.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Produk</th>
                        <th scope="col" class="px-5 py-3 font-medium">Jenis</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Stok</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Minimum</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Harga/kg</th>
                        <th scope="col" class="px-5 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-kopi-100">
                    @foreach ($products as $product)
                        <tr @class(['bg-red-50/50' => $product->isLowStock()])>
                            <td class="px-5 py-3">
                                <div class="font-medium text-stone-800">{{ $product->name }}</div>
                                <div class="text-xs text-stone-500">{{ $product->origin }}</div>
                            </td>
                            <td class="px-5 py-3 text-stone-600">{{ $product->type->label() }}</td>
                            <td class="px-5 py-3 text-right font-medium"><x-kg :value="$product->stock_kg" /></td>
                            <td class="px-5 py-3 text-right text-stone-500"><x-kg :value="$product->min_stock_kg" /></td>
                            <td class="px-5 py-3 text-right"><x-rupiah :value="$product->price_per_kg" /></td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @if ($product->isLowStock())
                                        <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">Menipis</span>
                                    @else
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Aman</span>
                                    @endif
                                    @unless ($product->is_active)
                                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-600">Nonaktif</span>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
