<x-layouts.public title="Keranjang" bleed>
    @php
        $step = App\Services\Cart::STEP_KG;
        $minOrders = $lines->map(fn (array $line): int => $line['product']->min_order_kg)->unique();
    @endphp

    {{-- Halaman keranjang (desain Figma P2): isi keranjang di kiri, ringkasan dan checkout di kanan. --}}
    <div class="site-container cart-page">
        <div class="cart-page__head">
            <h1 class="t-section">Keranjang</h1>
            <div class="cart-page__rule">
                <p class="cart-page__rule-title">
                    @if ($minOrders->count() === 1)
                        Minimal pembelian {{ Illuminate\Support\Number::format($minOrders->first(), locale: 'id') }} kg per produk
                    @else
                        Minimal pembelian per produk tertera di tiap biji kopi
                    @endif
                </p>
                <p class="muted">Ubah jumlah dengan tombol − dan + (per {{ $step }} kg) atau ketik langsung. Harga dan stok dicek ulang setiap kali halaman ini dibuka. Harga dikunci saat checkout.</p>
            </div>
        </div>

        @foreach ([...$errors->get('product_id'), ...$errors->get('cart')] as $message)
            <p class="alert" role="alert">{{ $message }}</p>
        @endforeach

        @if ($lines->isEmpty())
            <div class="cart-page__empty">
                <p class="t-title">Keranjang masih kosong.</p>
                <p class="muted">Pilih biji kopi lalu tekan Tambah untuk memasukkannya ke sini.</p>
                <a href="{{ route('catalog.index') }}" class="btn btn--primary">Lihat biji kopi</a>
            </div>
        @else
            <div class="cart-page__grid" data-cart data-has-problem="{{ $hasProblem ? '1' : '0' }}">
                <ul class="cart-items" role="list">
                    @foreach ($lines as $line)
                        @php
                            $product = $line['product'];
                            $rowErrors = $errors->getBag(App\Http\Requests\UpdateCartItemRequest::errorBagFor($product->id));
                            $inputId = 'qty-'.$product->id;
                            $availableKg = (int) floor($product->availableStockKg());
                        @endphp

                        <li class="cart-item">
                            @if ($product->thumbnailUrl())
                                <img class="cart-item__photo" src="{{ $product->thumbnailUrl() }}" width="96" height="96" alt="" loading="lazy">
                            @else
                                <span class="cart-item__photo cart-item__photo--empty"><img src="{{ asset('images/brand/icon-coffee.svg') }}" width="24" height="24" alt=""></span>
                            @endif

                            <div class="cart-item__body">
                                <a href="{{ route('catalog.show', $product) }}" class="cart-item__name">{{ $product->name }}</a>
                                <p class="cart-item__meta">{{ $product->type->label() }}, {{ $product->origin }}</p>
                                <p class="cart-item__meta"><x-rupiah :value="$product->price_per_kg" /> per kg, minimal {{ Illuminate\Support\Number::format($product->min_order_kg, locale: 'id') }} kg</p>

                                <form method="POST" action="{{ route('cart.update', $product) }}" class="cart-item__qty" data-cart-autosave data-saved-qty="{{ $line['qty_kg'] }}">
                                    @csrf
                                    @method('PATCH')
                                    <label for="{{ $inputId }}" class="visually-hidden">Jumlah {{ $product->name }} (kg)</label>

                                    <div class="cart-item__controls">
                                        <div class="stepper">
                                            <button type="button" class="stepper__button" data-qty-step="-{{ $step }}" data-qty-target="#{{ $inputId }}" hidden>
                                                <img src="{{ asset('images/brand/icon-minus.svg') }}" width="24" height="24" alt="">
                                                <span class="visually-hidden">Kurangi {{ $step }} kg {{ $product->name }}</span>
                                            </button>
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
                                                class="stepper__input figure"
                                                aria-describedby="{{ $inputId }}-error"
                                                @if ($rowErrors->any()) aria-invalid="true" @endif
                                                data-qty-guard
                                                data-product-name="{{ $product->name }}"
                                                data-qty-message="#{{ $inputId }}-error"
                                            >
                                            <span class="stepper__unit" aria-hidden="true">kg</span>
                                            <button type="button" class="stepper__button" data-qty-step="{{ $step }}" data-qty-target="#{{ $inputId }}" hidden>
                                                <img src="{{ asset('images/brand/icon-plus.svg') }}" width="24" height="24" alt="">
                                                <span class="visually-hidden">Tambah {{ $step }} kg {{ $product->name }}</span>
                                            </button>
                                        </div>
                                        <button type="submit" data-cart-save-button class="btn btn--secondary btn--sm">Ubah</button>
                                    </div>

                                    <p id="{{ $inputId }}-error" class="cart-item__error" aria-live="polite" data-hint="" @if ($rowErrors->isEmpty()) hidden @endif>{{ $rowErrors->first('qty_kg') }}</p>
                                    <p class="cart-item__status" aria-live="polite" data-cart-save-status hidden></p>
                                    @if ($rowErrors->any())
                                        <p class="cart-item__status" data-cart-kept-note>Jumlah di keranjang tetap {{ Illuminate\Support\Number::format($line['qty_kg'], locale: 'id') }} kg.</p>
                                    @endif
                                </form>

                                @if ($line['problem'])
                                    <p class="cart-item__problem">{{ $line['problem'] }}</p>
                                @endif
                            </div>

                            <div class="cart-item__end">
                                <p class="cart-item__subtotal figure" data-cart-line-subtotal><x-rupiah :value="$line['subtotal']" /></p>

                                <form method="POST" action="{{ route('cart.destroy', $product) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cart-item__remove">Hapus<span class="visually-hidden"> {{ $product->name }}</span></button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <aside class="cart-summary" aria-labelledby="ringkasan-heading">
                    <h2 id="ringkasan-heading" class="t-heading">Ringkasan</h2>

                    @if ($hasProblem)
                        <div class="cart-summary__notice">
                            <p class="cart-summary__notice-title">Ada jumlah yang perlu diubah</p>
                            <p>Perbaiki jumlah produk yang ditandai sebelum checkout.</p>
                        </div>
                    @endif

                    <div class="cart-summary__total">
                        <span>Subtotal</span>
                        <span class="cart-summary__total-value figure" data-cart-total><x-rupiah :value="$total" /></span>
                    </div>

                    @if (Route::has('checkout.create') && ! $hasProblem)
                        <a href="{{ route('checkout.create') }}" data-cart-checkout class="btn btn--primary btn--block">Lanjut ke checkout</a>
                    @else
                        <button type="button" disabled class="btn btn--block cart-summary__checkout-off">Lanjut ke checkout</button>
                    @endif

                    <p class="cart-summary__note">Ongkir dihitung di langkah berikutnya bila memilih diantar Lalamove.</p>
                    <a href="{{ route('catalog.index') }}" class="btn btn--ghost btn--block">Tambah biji kopi lain</a>
                </aside>
            </div>
        @endif
    </div>
</x-layouts.public>
