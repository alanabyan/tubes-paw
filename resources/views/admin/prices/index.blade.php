<x-layouts.panel title="Harga">
    <p class="text-sm text-stone-600">Ubah harga per kg di sini. Setiap perubahan dicatat di riwayat, dan pesanan yang sudah dibuat tetap memakai harga saat dipesan.</p>

    <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100" aria-labelledby="current-prices-heading">
        <h2 id="current-prices-heading" class="border-b border-kopi-100 px-5 py-4 font-semibold text-kopi-900">Harga saat ini</h2>

        @if ($products->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada produk.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Produk</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Harga per kg</th>
                            <th scope="col" class="px-5 py-3 font-medium">Harga baru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-kopi-100">
                        @foreach ($products as $product)
                            @php
                                $rowErrors = $errors->getBag(App\Http\Requests\Admin\UpdatePriceRequest::errorBagFor($product->id));
                                $inputId = 'price-'.$product->id;
                            @endphp
                            <tr class="align-top" data-price-row="{{ $product->id }}">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-stone-800">{{ $product->name }}</div>
                                    <div class="text-xs text-stone-500">
                                        {{ $product->type->label() }} · {{ $product->origin }}
                                        @unless ($product->is_active)
                                            · <span class="font-medium text-stone-600">Nonaktif</span>
                                        @endunless
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold whitespace-nowrap text-kopi-900 tabular-nums"><x-rupiah :value="$product->price_per_kg" /></td>
                                <td class="px-5 py-3">
                                    <form method="POST" action="{{ route('admin.prices.update', $product) }}" class="flex flex-col gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        @if ($filteredProductId)
                                            <input type="hidden" name="produk" value="{{ $filteredProductId }}">
                                        @endif
                                        <label for="{{ $inputId }}" class="sr-only">Harga per kg baru untuk {{ $product->name }}</label>
                                        <div class="flex gap-2">
                                            <div @class([
                                                'flex items-stretch overflow-hidden rounded-lg border bg-white focus-within:ring-2',
                                                'border-stone-300 focus-within:border-kopi-500 focus-within:ring-kopi-200' => $rowErrors->isEmpty(),
                                                'border-red-400 focus-within:border-red-500 focus-within:ring-red-100' => $rowErrors->any(),
                                            ])>
                                                <span class="flex items-center bg-stone-50 px-2.5 text-xs text-stone-500">Rp</span>
                                                <input
                                                    id="{{ $inputId }}"
                                                    name="price_per_kg"
                                                    type="number"
                                                    min="1"
                                                    step="1"
                                                    inputmode="numeric"
                                                    required
                                                    value="{{ $rowErrors->any() ? old('price_per_kg') : $product->price_per_kg }}"
                                                    class="w-32 px-3 py-1.5 text-sm tabular-nums outline-none"
                                                    @if ($rowErrors->any()) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
                                                >
                                                <span class="flex items-center bg-stone-50 px-2.5 text-xs text-stone-500">/kg</span>
                                            </div>
                                            <button type="submit" class="rounded-lg bg-kopi-800 px-3 py-1.5 text-xs font-medium whitespace-nowrap text-white transition hover:bg-kopi-900">Simpan</button>
                                        </div>
                                        @if ($rowErrors->any())
                                            <p id="{{ $inputId }}-error" class="text-xs text-red-600">{{ $rowErrors->first('price_per_kg') }}</p>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100" aria-labelledby="price-history-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-kopi-100 px-5 py-4">
            <h2 id="price-history-heading" class="font-semibold text-kopi-900">Riwayat harga</h2>

            <form method="GET" action="{{ route('admin.prices.index') }}" class="flex items-center gap-2">
                <label for="produk" class="text-sm text-stone-600">Produk</label>
                <select id="produk" name="produk" onchange="this.form.requestSubmit()" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm outline-none focus:border-kopi-500 focus:ring-2 focus:ring-kopi-200">
                    <option value="">Semua produk</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected($filteredProductId === $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-kopi-800 ring-1 ring-kopi-200">Terapkan</button></noscript>
            </form>
        </div>

        @if ($history->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada riwayat harga.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Produk</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Harga per kg</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Perubahan</th>
                            <th scope="col" class="px-5 py-3 font-medium">Berlaku</th>
                            <th scope="col" class="px-5 py-3 font-medium">Diubah oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-kopi-100">
                        @foreach ($history as $price)
                            @php($change = $price->previous_price === null ? null : $price->price_per_kg - (int) $price->previous_price)
                            <tr data-history-row>
                                <td class="px-5 py-3 font-medium text-stone-800">{{ $price->product->name }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums"><x-rupiah :value="$price->price_per_kg" /></td>
                                <td @class([
                                    'px-5 py-3 text-right whitespace-nowrap tabular-nums',
                                    'text-red-700' => $change > 0,
                                    'text-emerald-700' => $change < 0,
                                    'text-stone-400' => $change === null || $change === 0,
                                ])>
                                    @if ($change === null)
                                        Harga awal
                                    @else
                                        {{ $change > 0 ? '+' : '−' }}<x-rupiah :value="abs($change)" />
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs whitespace-nowrap text-stone-600">
                                    {{ $price->effective_from->translatedFormat('j M Y, H:i') }}
                                    @if ($price->effective_to)
                                        – {{ $price->effective_to->translatedFormat('j M Y, H:i') }}
                                    @else
                                        <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 font-medium text-emerald-700">Berlaku</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-stone-600">{{ $price->changedBy?->name ?? 'Sistem' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{ $history->links() }}
</x-layouts.panel>
