<x-layouts.public :title="$product->name" bleed>
    @php($canOrder = $product->canBeOrdered())
    @php($cartAvailable = Route::has('cart.store'))
    @php($qtyError = $errors->first('qty_kg'))
    @php($qtyHint = 'Bilangan bulat, '.Illuminate\Support\Number::format($product->min_order_kg, locale: 'id').'–'.Illuminate\Support\Number::format($availableKg, locale: 'id').' kg.')

    <div class="site-container">
        <a href="{{ route('catalog.index') }}" class="back-link">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M10 3 5 8l5 5"/></svg>
            <span>Kembali ke katalog</span>
        </a>

        <div class="offer">
            @if ($product->largePhotoUrl())
                <figure class="photo offer__photo">
                    <img src="{{ $product->largePhotoUrl() }}" width="1280" height="1280" alt="Biji kopi {{ $product->name }}" fetchpriority="high">
                </figure>
            @else
                <x-site.photo
                    :name="$product->type === App\Enums\CoffeeType::Robusta ? 'robusta' : 'arabika'"
                    class="offer__photo"
                    sizes="(min-width: 60rem) 55vw, 100vw"
                    priority
                />
            @endif

            <section class="offer__info" aria-labelledby="produk-heading">
                <div class="offer__title">
                    <span class="offer__type">{{ $product->type->label() }}</span>
                    <h1 id="produk-heading" class="t-display-s">{{ $product->name }}</h1>
                    <p class="offer__origin">Asal: {{ $product->origin }}</p>
                </div>

                <p class="offer__price">
                    <x-rupiah :value="$product->price_per_kg" class="figure" /><span class="offer__price-unit">/ kg</span>
                </p>

                <dl class="spec">
                    <div>
                        <dt>Stok tersedia</dt>
                        <dd @class(['is-out' => ! $canOrder])>
                            @if ($canOrder)
                                <x-kg :value="$availableKg" />
                            @else
                                Stok habis
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Minimal order</dt>
                        <dd><x-kg :value="$product->min_order_kg" /></dd>
                    </div>
                </dl>

                @error('product_id')
                    <p class="alert" role="alert">{{ $message }}</p>
                @enderror

                @if ($canOrder)
                    <form
                        method="POST"
                        action="{{ $cartAvailable ? route('cart.store') : '#' }}"
                        class="buy"
                        data-subtotal-form
                        data-price="{{ $product->price_per_kg }}"
                    >
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div class="buy__row">
                            <div class="field">
                                <label for="qty_kg" class="field__label">Jumlah</label>
                                <div @class(['field__control', 'is-invalid' => $qtyError])>
                                    <input
                                        id="qty_kg"
                                        name="qty_kg"
                                        type="number"
                                        value="{{ old('qty_kg', $product->min_order_kg) }}"
                                        min="{{ $product->min_order_kg }}"
                                        max="{{ $availableKg }}"
                                        step="1"
                                        inputmode="numeric"
                                        required
                                        data-subtotal-qty
                                        data-qty-guard
                                        data-product-name="{{ $product->name }}"
                                        data-qty-message="#qty_kg-desc"
                                        data-qty-invalid-target=".field__control"
                                        data-qty-invalid-class="is-invalid"
                                        class="field__input"
                                        aria-describedby="qty_kg-desc"
                                        @if ($qtyError) aria-invalid="true" @endif
                                    >
                                    <span class="field__suffix">kg</span>
                                </div>
                                <p
                                    id="qty_kg-desc"
                                    @class(['field__error' => $qtyError, 'field__hint' => ! $qtyError])
                                    data-hint="{{ $qtyHint }}"
                                    data-error-class="field__error"
                                    data-hint-class="field__hint"
                                    aria-live="polite"
                                >{{ $qtyError ?: $qtyHint }}</p>
                            </div>

                            <div class="buy__total">
                                <span class="buy__total-label">Perkiraan subtotal</span>
                                <span class="buy__total-value" data-subtotal-output aria-live="polite">
                                    {{ Illuminate\Support\Number::currency($product->price_per_kg * $product->min_order_kg, in: 'IDR', locale: 'id', precision: 0) }}
                                </span>
                            </div>
                        </div>

                        @if ($cartAvailable)
                            <button type="submit" class="btn btn--primary btn--block">Masukkan ke keranjang</button>
                        @else
                            <button type="button" disabled class="btn btn--primary btn--block">Masukkan ke keranjang (segera)</button>
                        @endif

                        <p class="buy__note">
                            Harga dikunci saat checkout. Ongkir Lalamove dihitung di halaman checkout bila memilih diantar.
                        </p>
                    </form>
                @else
                    <p class="alert alert--block">
                        Stok produk ini sedang tidak cukup untuk minimal order {{ Illuminate\Support\Number::format($product->min_order_kg, locale: 'id') }} kg. Silakan cek lagi nanti atau pilih produk lain.
                    </p>
                @endif
            </section>
        </div>
    </div>

    <x-site.order-steps />
</x-layouts.public>
