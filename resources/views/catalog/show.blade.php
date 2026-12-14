<x-layouts.public :title="$product->name">
    <a href="{{ route('catalog.index') }}" class="text-sm text-kopi-700 hover:underline">&larr; Kembali ke katalog</a>

    @php($canOrder = $product->canBeOrdered())
    @php($cartAvailable = Route::has('cart.store'))

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div @class([
            'flex aspect-[4/3] items-center justify-center rounded-3xl',
            'bg-linear-to-br from-kopi-300 to-kopi-500' => $product->type === App\Enums\CoffeeType::Arabika,
            'bg-linear-to-br from-kopi-700 to-kopi-950' => $product->type === App\Enums\CoffeeType::Robusta,
        ])>
            <svg viewBox="0 0 24 24" class="size-28 text-white/80" fill="currentColor" aria-hidden="true">
                <path d="M12 2c4.4 0 8 4.5 8 10s-3.6 10-8 10-8-4.5-8-10 3.6-10 8-10Zm-.6 3.2c-1.5 1.7-1.9 3.6-1.1 5.6.6 1.6.6 3.2-.2 4.8-.5 1-.4 1.9.2 2.9.3.4.8.5 1.2.2 2.7-2.1 3.5-6.3 1.8-10.1-.6-1.3-.9-2.5-.8-3.8 0-.6-.7-1-1.1-.6Z"/>
            </svg>
        </div>

        <section class="flex flex-col gap-6">
            <div class="flex flex-col gap-2">
                <span class="w-fit rounded-full bg-kopi-100 px-2.5 py-0.5 text-xs font-medium text-kopi-800">{{ $product->type->label() }}</span>
                <h1 class="text-3xl font-semibold tracking-tight text-kopi-950">{{ $product->name }}</h1>
                <p class="text-stone-500">Asal: {{ $product->origin }}</p>
            </div>

            <p class="text-3xl font-semibold text-kopi-900">
                <x-rupiah :value="$product->price_per_kg" /><span class="text-base font-normal text-stone-500"> / kg</span>
            </p>

            <dl class="grid grid-cols-2 gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                <div>
                    <dt class="text-xs text-stone-500">Stok tersedia</dt>
                    <dd @class(['text-lg font-semibold', 'text-red-600' => ! $canOrder])>
                        @if ($canOrder)
                            <x-kg :value="$availableKg" />
                        @else
                            Stok habis
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-stone-500">Minimal order</dt>
                    <dd class="text-lg font-semibold"><x-kg :value="$product->min_order_kg" /></dd>
                </div>
            </dl>

            @error('product_id')
                <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100" role="alert">{{ $message }}</p>
            @enderror

            @if ($canOrder)
                <form
                    method="POST"
                    action="{{ $cartAvailable ? route('cart.store') : '#' }}"
                    class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100"
                    data-subtotal-form
                    data-price="{{ $product->price_per_kg }}"
                >
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <x-form.input
                        name="qty_kg"
                        label="Jumlah"
                        type="number"
                        suffix="kg"
                        :value="$product->min_order_kg"
                        :min="$product->min_order_kg"
                        :max="$availableKg"
                        step="1"
                        inputmode="numeric"
                        required
                        data-subtotal-qty
                        :hint="'Bilangan bulat, '.Illuminate\Support\Number::format($product->min_order_kg, locale: 'id').'–'.Illuminate\Support\Number::format($availableKg, locale: 'id').' kg.'"
                    />

                    <div class="flex items-baseline justify-between border-t border-kopi-100 pt-4">
                        <span class="text-sm text-stone-600">Perkiraan subtotal</span>
                        <span class="text-xl font-semibold text-kopi-900 tabular-nums" data-subtotal-output aria-live="polite">
                            {{ Illuminate\Support\Number::currency($product->price_per_kg * $product->min_order_kg, in: 'IDR', locale: 'id', precision: 0) }}
                        </span>
                    </div>

                    @if ($cartAvailable)
                        <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-kopi-900">
                            Masukkan ke keranjang
                        </button>
                    @else
                        <button type="button" disabled class="cursor-not-allowed rounded-lg bg-stone-200 px-4 py-2.5 text-sm font-medium text-stone-500">
                            Masukkan ke keranjang (segera)
                        </button>
                    @endif

                    <p class="text-xs text-stone-500">
                        Harga dikunci saat checkout. Ongkir Lalamove dihitung di halaman checkout bila memilih diantar.
                    </p>
                </form>
            @else
                <p class="rounded-2xl bg-red-50 p-5 text-sm text-red-700 ring-1 ring-red-100">
                    Stok produk ini sedang tidak cukup untuk minimal order {{ Illuminate\Support\Number::format($product->min_order_kg, locale: 'id') }} kg. Silakan cek lagi nanti atau pilih produk lain.
                </p>
            @endif
        </section>
    </div>
</x-layouts.public>
