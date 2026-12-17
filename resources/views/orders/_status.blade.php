{{-- Status pesanan setelah tahap bayar (desain Figma P5 "Status Pesanan"): timeline, rincian, alamat antar. --}}
@php
    $timeline = new App\Services\OrderTimeline($order);
    $badge = $timeline->badge();
    $isPickup = $order->delivery_type === App\Enums\DeliveryType::Pickup;
    $delivery = $order->delivery;
    $status = $order->status;
    $isClosed = in_array($status, [App\Enums\OrderStatus::PendingPayment, App\Enums\OrderStatus::Expired, App\Enums\OrderStatus::Failed], true);
    $warehouseAddress = config('services.warehouse.address');
    $distanceKm = $delivery?->distanceFromWarehouseKm();
    $stateLabels = ['done' => 'selesai', 'current' => 'sedang berjalan', 'todo' => 'belum'];
@endphp

<div class="site-container status-page">
    @if (session('status'))
        <div class="site-flash" role="status">{{ session('status') }}</div>
    @endif

    <div class="status-page__head">
        <h1 class="status-page__title">Status pesanan</h1>

        <form method="GET" action="{{ route('orders.track') }}" class="status-page__lookup">
            <x-site.field name="kode" id="lookup-kode" label="Kode pesanan" :value="$order->code" autocomplete="off" maxlength="30" required />
            <button type="submit" class="btn btn--dark">Cek</button>
        </form>
    </div>

    <div class="status-page__grid">
        <section class="status-card" aria-labelledby="status-heading">
            <div class="status-card__head">
                <div class="status-card__heading">
                    <h2 id="status-heading" class="status-card__title">Pesanan {{ $order->code }}</h2>
                    <p class="muted">{{ $isPickup ? 'Ambil sendiri di gudang' : 'Diantar ke alamatmu' }}</p>
                </div>
                <p class="badge badge--{{ $badge['tone'] }}" data-order-status>{{ $badge['label'] }}</p>
            </div>

            @if ($timeline->hasSteps())
                <ol class="timeline" aria-label="Perjalanan pesanan">
                    @foreach ($timeline->steps() as $step)
                        <li class="timeline__step timeline__step--{{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                            <span class="timeline__marker" aria-hidden="true">
                                <span class="timeline__dot">
                                    @if ($step['state'] === 'done')
                                        <img src="{{ asset('images/brand/icon-check.svg') }}" alt="" width="18" height="18">
                                    @elseif ($step['state'] === 'current')
                                        <img src="{{ asset('images/brand/icon-clock.svg') }}" alt="" width="18" height="18">
                                    @endif
                                </span>
                                @unless ($loop->last)
                                    <span class="timeline__line"></span>
                                @endunless
                            </span>
                            <div class="timeline__text">
                                <p class="timeline__label">{{ $step['label'] }}<span class="visually-hidden"> ({{ $stateLabels[$step['state']] }})</span></p>
                                @if ($step['time'] || $step['meta'])
                                    <p class="timeline__meta">
                                        @if ($step['time'])
                                            <time datetime="{{ $step['time']->toIso8601String() }}">{{ $step['time']->timezone(config('app.timezone'))->translatedFormat('j M, H.i') }}</time>{{ $step['meta'] ? ', ' : '' }}
                                        @endif
                                        {{ $step['meta'] }}
                                    </p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @elseif ($status === App\Enums\OrderStatus::NeedsRefund)
                <p class="status-card__message">Pembayaranmu sudah kami terima, tetapi stok ternyata tidak mencukupi. Admin akan menghubungimu untuk pengembalian dana.</p>
            @elseif ($status === App\Enums\OrderStatus::Failed)
                <p class="status-card__message">Pembayaran gagal. Silakan buat pesanan baru.</p>
            @else
                <p class="status-card__message">Batas waktu pembayaran sudah habis dan stok yang disisihkan sudah dilepas. Silakan buat pesanan baru.</p>
            @endif

            @if ($delivery?->share_link && $status === App\Enums\OrderStatus::Shipping)
                <div class="status-card__foot">
                    <p class="status-card__note">Lihat posisi mobil dan estimasi tiba.</p>
                    <a href="{{ $delivery->share_link }}" target="_blank" rel="noopener" class="btn btn--primary">Lacak pengiriman</a>
                </div>
            @elseif (! $isPickup && $status === App\Enums\OrderStatus::Paid)
                <p class="status-card__note">Kurir Lalamove kami pesankan setelah biji kopi selesai dikemas.</p>
            @elseif ($status === App\Enums\OrderStatus::Shipping)
                <p class="status-card__note">Kurir Lalamove sedang disiapkan. Link lacak muncul di sini begitu driver ditemukan.</p>
            @elseif ($status === App\Enums\OrderStatus::ReadyForPickup)
                <p class="status-card__note">Pesanan siap diambil. Tunjukkan kode pesanan ini saat datang ke gudang.</p>
            @elseif ($isClosed)
                <div class="status-card__foot">
                    <p class="status-card__note">Stok dan harga terbaru ada di daftar harga.</p>
                    <a href="{{ route('catalog.index') }}" class="btn btn--primary">Lihat biji kopi</a>
                </div>
            @endif
        </section>

        <div class="status-page__side">
            <section class="status-card status-card--summary" aria-labelledby="summary-heading">
                <h2 id="summary-heading" class="status-card__subtitle">Rincian pesanan</h2>
                <ul class="status-lines">
                    @foreach ($order->items as $item)
                        <li>
                            <span>{{ $item->product->name }} {{ Illuminate\Support\Number::format($item->qty_kg, locale: 'id') }} kg</span>
                            <x-rupiah :value="$item->subtotal" />
                        </li>
                    @endforeach
                    @unless ($isPickup)
                        <li><span>Ongkir</span><x-rupiah :value="$order->delivery_fee" /></li>
                    @endunless
                </ul>
                <hr class="pay-card__rule">
                <div class="status-lines__total">
                    <span>{{ $isClosed ? 'Total' : 'Total dibayar' }}</span>
                    <x-rupiah :value="$order->total" />
                </div>
                @if ($order->hasPaymentReceipt())
                    <a href="{{ route('orders.receipt', $order->code) }}" class="btn btn--secondary btn--sm" data-receipt-download>Unduh bukti bayar (PDF)</a>
                @endif
            </section>

            @if ($isPickup)
                <section class="status-card status-card--place" aria-labelledby="place-heading">
                    <h2 id="place-heading" class="status-card__place-title">
                        <img src="{{ asset('images/brand/icon-map-pin.svg') }}" alt="" width="20" height="20">
                        Ambil di gudang
                    </h2>
                    @if ($warehouseAddress)
                        <p class="muted">{{ $warehouseAddress }}</p>
                    @endif
                    <p class="status-card__note">Sebutkan kode pesanan beserta nama atau nomor WhatsApp pemesan saat mengambil.</p>
                </section>
            @elseif ($delivery)
                <section class="status-card status-card--place" aria-labelledby="place-heading" data-delivery-info>
                    <h2 id="place-heading" class="status-card__place-title">
                        <img src="{{ asset('images/brand/icon-map-pin.svg') }}" alt="" width="20" height="20">
                        Alamat antar
                    </h2>
                    <p class="muted">{{ $delivery->dropoff_address }}</p>
                    <p class="status-card__note">
                        @if ($distanceKm !== null)
                            Sekitar {{ Illuminate\Support\Number::format($distanceKm, precision: 1, locale: 'id') }} km dari gudang.
                        @endif
                        Kendaraan: {{ App\Services\DeliveryVehicle::label($delivery->service_type) }}
                    </p>
                </section>
            @endif
        </div>
    </div>

    @if ($delivery?->lalamove_order_id)
        <x-delivery-tracking :delivery="$delivery" />
    @endif
</div>
