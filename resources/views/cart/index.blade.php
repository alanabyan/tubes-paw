<x-layouts.public title="Keranjang">
    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-semibold tracking-tight text-kopi-950">Keranjang</h1>
        <p class="text-stone-600">Harga dan stok dicek ulang setiap kali halaman ini dibuka. Harga dikunci saat checkout.</p>
    </div>

    @foreach ([...$errors->get('product_id'), ...$errors->get('cart')] as $message)
        <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100" role="alert">{{ $message }}</p>
    @endforeach

    @if ($lines->isEmpty())
        <div class="flex flex-col items-center gap-4 rounded-2xl bg-white px-6 py-16 text-center ring-1 ring-kopi-100">
            <p class="text-lg font-medium text-kopi-900">Keranjang masih kosong.</p>
            <a href="{{ route('catalog.index') }}" class="rounded-lg bg-kopi-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-kopi-900">Lihat katalog</a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start" data-cart data-has-problem="{{ $hasProblem ? '1' : '0' }}">
            <ul class="flex flex-col gap-4">
                @foreach ($lines as $line)
                    @php
                        $product = $line['product'];
                        $rowErrors = $errors->getBag(App\Http\Requests\UpdateCartItemRequest::errorBagFor($product->id));
                        $inputId = 'qty-'.$product->id;
                        $availableKg = (int) floor($product->availableStockKg());
                    @endphp

                    <li class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex flex-col gap-1">
                            <a href="{{ route('catalog.show', $product) }}" class="text-lg font-semibold text-kopi-950 hover:underline">{{ $product->name }}</a>
                            <p class="text-sm text-stone-600">{{ $product->type->label() }} · <x-rupiah :value="$product->price_per_kg" /> / kg</p>
                            <p class="text-sm text-stone-600">Minimal <x-kg :value="$product->min_order_kg" /></p>

                            @if ($line['problem'])
                                <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 ring-1 ring-amber-100">{{ $line['problem'] }}</p>
                            @endif
                        </div>

                        <div class="flex flex-col gap-3 sm:items-end">
                            <form method="POST" action="{{ route('cart.update', $product) }}" class="flex flex-col gap-1.5" data-cart-autosave data-saved-qty="{{ $line['qty_kg'] }}">
                                @csrf
                                @method('PATCH')
                                <label for="{{ $inputId }}" class="text-xs text-stone-600">Jumlah (kg)</label>
                                <div class="flex gap-2">
                                    <input
                                        id="{{ $inputId }}"
                                        name="qty_kg"
                                        type="number"
                                        min="{{ $product->min_order_kg }}"
                                        @if ($availableKg >= $product->min_order_kg) max="{{ $availableKg }}" @endif
                                        step="1"
                                        inputmode="numeric"
                                        required
                                        value="{{ $rowErrors->any() ? old('qty_kg', $line['qty_kg']) : $line['qty_kg'] }}"
                                        class="w-28 rounded-lg border border-stone-400 bg-white px-3 py-2 text-sm outline-none focus:border-kopi-500 focus:ring-2 focus:ring-kopi-200 aria-invalid:border-red-500 aria-invalid:focus:ring-red-100"
                                        aria-describedby="{{ $inputId }}-error"
                                        @if ($rowErrors->any()) aria-invalid="true" @endif
                                        data-qty-guard
                                        data-product-name="{{ $product->name }}"
                                        data-qty-message="#{{ $inputId }}-error"
                                    >
                                    <button type="submit" data-cart-save-button class="rounded-lg bg-kopi-100 px-3 py-2 text-sm font-medium text-kopi-900 transition hover:bg-kopi-200">Ubah</button>
                                </div>
                                <p id="{{ $inputId }}-error" class="text-sm text-red-600" aria-live="polite" data-hint="" @if ($rowErrors->isEmpty()) hidden @endif>{{ $rowErrors->first('qty_kg') }}</p>
                                <p class="text-xs text-stone-600" aria-live="polite" data-cart-save-status hidden></p>
                                @if ($rowErrors->any())
                                    <p class="text-sm text-stone-600" data-cart-kept-note>Jumlah di keranjang tetap {{ Illuminate\Support\Number::format($line['qty_kg'], locale: 'id') }} kg.</p>
                                @endif
                            </form>

                            <p class="text-lg font-semibold text-kopi-900 tabular-nums" data-cart-line-subtotal><x-rupiah :value="$line['subtotal']" /></p>

                            <form method="POST" action="{{ route('cart.destroy', $product) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-red-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            <aside class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100 lg:sticky lg:top-20">
                <div class="flex items-baseline justify-between">
                    <span class="text-sm text-stone-600">Total barang</span>
                    <span class="text-xl font-semibold text-kopi-900 tabular-nums" data-cart-total><x-rupiah :value="$total" /></span>
                </div>
                <p class="text-xs text-stone-600">Belum termasuk ongkir. Ongkir Lalamove dihitung di checkout bila memilih diantar.</p>

                @if ($hasProblem)
                    <p class="text-sm text-amber-800">Perbaiki jumlah produk yang ditandai sebelum checkout.</p>
                @endif

                @if (Route::has('checkout.create') && ! $hasProblem)
                    <a href="{{ route('checkout.create') }}" data-cart-checkout class="rounded-lg bg-kopi-800 px-4 py-2.5 text-center text-sm font-medium text-white transition hover:bg-kopi-900">Lanjut ke checkout</a>
                @else
                    <button type="button" disabled class="cursor-not-allowed rounded-lg bg-stone-200 px-4 py-2.5 text-sm font-medium text-stone-600">
                        Lanjut ke checkout{{ Route::has('checkout.create') ? '' : ' (segera)' }}
                    </button>
                @endif

                <a href="{{ route('catalog.index') }}" class="text-center text-sm text-kopi-700 hover:underline">Tambah produk lain</a>
            </aside>
        </div>
    @endif
</x-layouts.public>
