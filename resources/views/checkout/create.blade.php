<x-layouts.public title="Checkout">
    <a href="{{ route('cart.index') }}" class="text-sm text-kopi-700 hover:underline">&larr; Kembali ke keranjang</a>

    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-semibold tracking-tight text-kopi-950">Checkout</h1>
        <p class="text-stone-500">Isi data pemesan. Tidak perlu membuat akun.</p>
    </div>

    @if ($errors->has('cart'))
        <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100" role="alert">
            <p class="font-medium">Pesanan belum bisa dibuat:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->get('cart') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('checkout.store') }}" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        @csrf
        <input type="hidden" name="expected_total" value="{{ $total }}" data-expected-total data-subtotal="{{ $total }}">

        <div class="flex flex-col gap-6">
            <section class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                <h2 class="text-lg font-semibold text-kopi-950">Data pemesan</h2>

                <x-form.input name="customer_name" label="Nama lengkap" autocomplete="name" maxlength="100" required />
                <x-form.input name="phone" label="No. HP (WhatsApp)" type="tel" autocomplete="tel" inputmode="tel" placeholder="081234567890" required
                    hint="Dipakai untuk cek status pesanan dan dicocokkan saat pengambilan." />
                <x-form.input name="email" label="Email" type="email" autocomplete="email" maxlength="150" required
                    hint="Info pembayaran dan status pesanan dikirim ke sini." />
            </section>

            @php
                $pickup = App\Enums\DeliveryType::Pickup->value;
                $deliveryValue = App\Enums\DeliveryType::Delivery->value;
                $canDeliver = $vehicleLabel !== null;
                $selectedType = old('delivery_type', $pickup) === $deliveryValue && $canDeliver ? $deliveryValue : $pickup;
            @endphp

            <fieldset class="flex flex-col gap-3 rounded-2xl bg-white p-5 ring-1 ring-kopi-100" data-delivery-type>
                <legend class="sr-only">Cara pengambilan</legend>
                <h2 class="text-lg font-semibold text-kopi-950" aria-hidden="true">Cara pengambilan</h2>

                <label class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-kopi-300 has-checked:bg-kopi-50 has-checked:ring-2 has-checked:ring-kopi-600">
                    <input type="radio" name="delivery_type" value="{{ $pickup }}" @checked($selectedType === $pickup) class="mt-1 accent-kopi-800">
                    <span class="flex flex-col gap-1">
                        <span class="font-medium text-kopi-950">{{ App\Enums\DeliveryType::Pickup->label() }}</span>
                        <span class="text-sm text-stone-500">Tanpa ongkir. Ambil di gudang setelah admin menandai pesanan siap diambil.</span>
                        @if (config('services.warehouse.address'))
                            <span class="text-sm text-stone-600">Gudang: {{ config('services.warehouse.address') }}</span>
                        @endif
                    </span>
                </label>

                @if ($canDeliver)
                    <label class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-kopi-300 has-checked:bg-kopi-50 has-checked:ring-2 has-checked:ring-kopi-600">
                        <input type="radio" name="delivery_type" value="{{ $deliveryValue }}" @checked($selectedType === $deliveryValue) class="mt-1 accent-kopi-800">
                        <span class="flex flex-col gap-1">
                            <span class="font-medium text-kopi-950">{{ App\Enums\DeliveryType::Delivery->label() }}</span>
                            <span class="text-sm text-stone-500">Ongkir dihitung dari titik di peta. Total <x-kg :value="$totalKg" />, kendaraan: {{ $vehicleLabel }}.</span>
                        </span>
                    </label>
                @else
                    <label class="flex cursor-not-allowed gap-3 rounded-xl p-4 text-stone-400 ring-1 ring-stone-200" aria-disabled="true">
                        <input type="radio" name="delivery_type" value="{{ $deliveryValue }}" disabled class="mt-1">
                        <span class="flex flex-col gap-1">
                            <span class="font-medium">{{ App\Enums\DeliveryType::Delivery->label() }} (tidak tersedia)</span>
                            <span class="text-sm">Total <x-kg :value="$totalKg" /> melebihi muatan kendaraan Lalamove terbesar (<x-kg :value="$maxDeliveryKg" />).</span>
                        </span>
                    </label>
                @endif

                @error('delivery_type')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>

            @if ($canDeliver)
                <section
                    @class(['flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100', 'hidden' => $selectedType !== $deliveryValue])
                    data-delivery-panel
                    data-quote-url="{{ route('checkout.quote') }}"
                    data-warehouse-lat="{{ config('services.warehouse.lat') }}"
                    data-warehouse-lng="{{ config('services.warehouse.lng') }}"
                    aria-labelledby="delivery-heading"
                >
                    <div class="flex flex-col gap-1">
                        <h2 id="delivery-heading" class="text-lg font-semibold text-kopi-950">Alamat antar</h2>
                        <p class="text-sm text-stone-500">Klik peta atau geser penanda ke lokasi tujuan. Ongkir dihitung otomatis.</p>
                    </div>

                    <div class="relative">
                        <div class="h-80 w-full overflow-hidden rounded-xl bg-kopi-100 ring-1 ring-kopi-200" data-delivery-map role="application" aria-label="Peta untuk memilih titik antar"></div>
                        <button type="button" class="absolute right-3 bottom-3 z-[500] rounded-lg bg-white px-3 py-1.5 text-xs font-medium text-kopi-900 shadow ring-1 ring-kopi-200 hover:bg-kopi-50" data-locate-me>
                            Gunakan lokasi saya
                        </button>
                    </div>

                    <input type="hidden" name="dropoff_lat" value="{{ old('dropoff_lat') }}" data-dropoff-lat>
                    <input type="hidden" name="dropoff_lng" value="{{ old('dropoff_lng') }}" data-dropoff-lng>

                    <x-form.textarea name="dropoff_address" label="Alamat lengkap" maxlength="500" rows="3"
                        placeholder="Nama jalan, nomor, RT/RW, kelurahan, kecamatan, kota, patokan"
                        hint="Ditulis untuk kurir. Titik di peta tetap dipakai untuk menghitung ongkir." data-dropoff-address />

                    <p class="rounded-lg px-3 py-2 text-sm" data-quote-status aria-live="polite"></p>

                    @foreach (['delivery', 'dropoff_lat', 'dropoff_lng'] as $field)
                        @error($field)
                            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    @endforeach
                </section>
            @endif

            <x-bank-picker :banks="$banks" />
        </div>

        <aside class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100 lg:sticky lg:top-20">
            <h2 class="text-lg font-semibold text-kopi-950">Ringkasan pesanan</h2>

            <ul class="flex flex-col gap-3 text-sm">
                @foreach ($lines as $line)
                    <li class="flex justify-between gap-4">
                        <span>
                            <span class="font-medium text-kopi-950">{{ $line['product']->name }}</span><br>
                            <span class="text-stone-500"><x-kg :value="$line['qty_kg']" /> × <x-rupiah :value="$line['product']->price_per_kg" /></span>
                        </span>
                        <span class="shrink-0 tabular-nums"><x-rupiah :value="$line['subtotal']" /></span>
                    </li>
                @endforeach
            </ul>

            <dl class="flex flex-col gap-2 border-t border-kopi-100 pt-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-stone-600">Subtotal</dt>
                    <dd class="tabular-nums"><x-rupiah :value="$total" /></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-stone-600">Ongkir</dt>
                    <dd class="tabular-nums" data-fee-output><x-rupiah :value="0" /></dd>
                </div>
                <div class="flex items-baseline justify-between border-t border-kopi-100 pt-2">
                    <dt class="font-medium text-kopi-950">Total</dt>
                    <dd class="text-xl font-semibold text-kopi-900 tabular-nums" data-total-output><x-rupiah :value="$total" /></dd>
                </div>
            </dl>

            <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-kopi-900 disabled:cursor-not-allowed disabled:bg-stone-300" data-checkout-submit>
                Buat pesanan
            </button>

            <p class="text-xs text-stone-500">
                Setelah pesanan dibuat, stok disisihkan untuk Anda dan Anda punya waktu {{ App\Models\Order::PAYMENT_WINDOW_HOURS }} jam untuk membayar lewat Virtual Account. Lewat dari itu pesanan otomatis batal.
            </p>
        </aside>
    </form>
</x-layouts.public>
