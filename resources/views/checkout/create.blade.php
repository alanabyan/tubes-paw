<x-layouts.public title="Checkout" bleed>
    @php
        $pickup = App\Enums\DeliveryType::Pickup->value;
        $deliveryValue = App\Enums\DeliveryType::Delivery->value;
        $canDeliver = $vehicleLabel !== null;
        $selectedType = old('delivery_type', $pickup) === $deliveryValue && $canDeliver ? $deliveryValue : $pickup;
        $warehouseAddress = config('services.warehouse.address');
        $payLabel = fn (int $amount): string => 'Bayar '.Illuminate\Support\Number::currency($amount, in: 'IDR', locale: 'id', precision: 0);
    @endphp

    {{-- Checkout (desain Figma P3): data pemesan, cara ambil, pembayaran di kiri; ringkasan dan tombol bayar di kanan. --}}
    <div class="site-container checkout-page">
        <div class="checkout-page__head">
            <a href="{{ route('cart.index') }}" class="back-link">
                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3 5 8l5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Kembali ke keranjang
            </a>
            <h1 class="t-section">Checkout</h1>
            <p class="muted">Tidak perlu membuat akun.</p>
        </div>

        @if ($errors->has('cart'))
            <div class="alert" role="alert">
                <p><strong>Pesanan belum bisa dibuat:</strong></p>
                <ul class="checkout-page__errors">
                    @foreach ($errors->get('cart') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" class="checkout-page__grid">
            @csrf
            <input type="hidden" name="expected_total" value="{{ $total }}" data-expected-total data-subtotal="{{ $total }}">

            <div class="checkout-page__main">
                <section class="checkout-card" aria-labelledby="pemesan-heading">
                    <h2 id="pemesan-heading" class="checkout-card__title">Data pemesan</h2>

                    <div class="checkout-card__row">
                        <x-site.field name="customer_name" label="Nama lengkap" placeholder="Contoh: Rina" autocomplete="name" maxlength="100" required />
                        <x-site.field name="phone" label="Nomor WhatsApp" type="tel" placeholder="0812 3456 7890" autocomplete="tel" inputmode="tel" required
                            hint="Dipakai untuk cek status pesanan dan dicocokkan saat pengambilan." />
                    </div>
                    <x-site.field name="email" label="Email" type="email" placeholder="nama@email.com" autocomplete="email" maxlength="150" required
                        hint="Info pembayaran dan status pesanan dikirim ke sini." />
                </section>

                <section class="checkout-card" aria-labelledby="ambil-heading">
                    <h2 id="ambil-heading" class="checkout-card__title">Cara ambil pesanan</h2>

                    <fieldset class="option-grid" data-delivery-type>
                        <legend class="visually-hidden">Cara ambil pesanan</legend>

                        <label class="option option--icon">
                            <input type="radio" name="delivery_type" value="{{ $pickup }}" @checked($selectedType === $pickup) class="option__radio">
                            <img src="{{ asset('images/brand/icon-store.svg') }}" width="28" height="28" alt="" class="option__icon">
                            <span class="option__text">
                                <span class="option__title">Ambil di gudang</span>
                                <span class="option__meta">Gratis, ambil setelah pesanan ditandai siap</span>
                            </span>
                        </label>

                        @if ($canDeliver)
                            <label class="option option--icon">
                                <input type="radio" name="delivery_type" value="{{ $deliveryValue }}" @checked($selectedType === $deliveryValue) class="option__radio">
                                <img src="{{ asset('images/brand/icon-truck.svg') }}" width="28" height="28" alt="" class="option__icon">
                                <span class="option__text">
                                    <span class="option__title">Diantar Lalamove</span>
                                    <span class="option__meta">Ongkir dari titik di peta, {{ $vehicleLabel }} untuk <x-kg :value="$totalKg" /></span>
                                </span>
                            </label>
                        @else
                            <label class="option option--icon option--disabled" aria-disabled="true">
                                <input type="radio" name="delivery_type" value="{{ $deliveryValue }}" disabled class="option__radio">
                                <img src="{{ asset('images/brand/icon-truck.svg') }}" width="28" height="28" alt="" class="option__icon">
                                <span class="option__text">
                                    <span class="option__title">Diantar (tidak tersedia)</span>
                                    <span class="option__meta">Total <x-kg :value="$totalKg" /> melebihi muatan kendaraan Lalamove terbesar (<x-kg :value="$maxDeliveryKg" />).</span>
                                </span>
                            </label>
                        @endif
                    </fieldset>

                    @if ($warehouseAddress)
                        <p class="checkout-card__note">Alamat gudang: {{ $warehouseAddress }}</p>
                    @endif

                    @error('delivery_type')
                        <p class="field__error" role="alert">{{ $message }}</p>
                    @enderror

                    @if ($canDeliver)
                        <div
                            @class(['checkout-delivery', 'hidden' => $selectedType !== $deliveryValue])
                            data-delivery-panel
                            data-quote-url="{{ route('checkout.quote') }}"
                            data-address-url="{{ route('checkout.address') }}"
                            data-warehouse-lat="{{ config('services.warehouse.lat') }}"
                            data-warehouse-lng="{{ config('services.warehouse.lng') }}"
                        >
                            <x-site.field name="dropoff_address" label="Alamat lengkap" maxlength="500"
                                placeholder="Nama jalan, kelurahan, kecamatan, kota" data-dropoff-address
                                hint="Terisi otomatis saat kamu menandai titik di peta. Periksa lagi dan ubah bila kurang tepat." />

                            <div class="checkout-card__row">
                                <x-site.field name="dropoff_building" label="Blok / gedung (opsional)" maxlength="100" placeholder="Contoh: Blok B / Menara A" />
                                <x-site.field name="dropoff_unit" label="Nomor rumah / unit (opsional)" maxlength="50" placeholder="Contoh: No. 12 / Unit 08" />
                            </div>

                            <div class="field">
                                <p class="field__label" id="titik-label">Titik pengantaran</p>
                                <div class="checkout-map" data-delivery-map role="application" aria-labelledby="titik-label"></div>
                                <div class="checkout-map__bar">
                                    <p class="field__hint">Klik peta atau geser penanda ke lokasi tujuan agar kurir mudah menemukanmu. Ongkir dihitung otomatis.</p>
                                    <button type="button" class="btn btn--secondary btn--sm" data-locate-me>Gunakan lokasi saya</button>
                                </div>
                                <p class="quote-status" data-quote-status aria-live="polite"></p>
                            </div>

                            <input type="hidden" name="dropoff_lat" value="{{ old('dropoff_lat') }}" data-dropoff-lat>
                            <input type="hidden" name="dropoff_lng" value="{{ old('dropoff_lng') }}" data-dropoff-lng>

                            <x-site.field name="dropoff_note" label="Catatan untuk kurir (opsional)" maxlength="200" placeholder="Contoh: Pagar hitam, hubungi saya saat sudah sampai" />

                            @foreach (['delivery', 'dropoff_lat', 'dropoff_lng'] as $field)
                                @error($field)
                                    <p class="field__error" role="alert">{{ $message }}</p>
                                @enderror
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="checkout-card">
                    <x-bank-picker :banks="$banks" />
                </section>
            </div>

            <aside class="checkout-summary" aria-labelledby="ringkasan-heading">
                <h2 id="ringkasan-heading" class="checkout-card__title">Ringkasan pesanan</h2>

                <ul class="checkout-summary__lines" role="list">
                    @foreach ($lines as $line)
                        <li>
                            <span>
                                {{ $line['product']->name }}
                                <span class="checkout-summary__qty"><x-kg :value="$line['qty_kg']" /> × <x-rupiah :value="$line['product']->price_per_kg" /></span>
                            </span>
                            <span class="figure"><x-rupiah :value="$line['subtotal']" /></span>
                        </li>
                    @endforeach
                </ul>

                <dl class="checkout-summary__sums">
                    <div>
                        <dt>Subtotal</dt>
                        <dd class="figure"><x-rupiah :value="$total" /></dd>
                    </div>
                    <div>
                        <dt>Ongkir</dt>
                        <dd class="figure" data-fee-output><x-rupiah :value="0" /></dd>
                    </div>
                    <div class="checkout-summary__total">
                        <dt>Total</dt>
                        <dd class="figure" data-total-output><x-rupiah :value="$total" /></dd>
                    </div>
                </dl>

                <button type="submit" class="btn btn--primary btn--block" data-checkout-submit data-pay-prefix="Bayar">{{ $payLabel($total) }}</button>

                <p class="checkout-summary__note">
                    Nomor Virtual Account muncul setelah kamu menekan tombol bayar. Stok disisihkan untukmu selama {{ App\Models\Order::PAYMENT_WINDOW_HOURS }} jam; lewat dari itu pesanan otomatis batal.
                </p>
            </aside>
        </form>
    </div>
</x-layouts.public>
