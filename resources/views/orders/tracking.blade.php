<x-layouts.public :title="'Lacak pengiriman '.$order->code" bleed>
    {{-- Lacak pengiriman Lalamove (desain Figma P6). Semua isi dari data asli: webhook Lalamove, alamat checkout, koordinat gudang. --}}
    @php
        $badge = (new App\Services\OrderTimeline($order))->badge();
        $vehicle = preg_replace('/\s*\(.*\)$/', '', App\Services\DeliveryVehicle::label($delivery->service_type));
        $logs = $delivery->trackingLogs->filter->isCustomerFacing()->values();
        $isDelivered = $delivery->status === App\Enums\DeliveryStatus::Completed;
        $hasFailed = in_array($delivery->status, [App\Enums\DeliveryStatus::Canceled, App\Enums\DeliveryStatus::Rejected, App\Enums\DeliveryStatus::Expired], true);
        $isPickedUp = in_array($delivery->status, [App\Enums\DeliveryStatus::PickedUp, App\Enums\DeliveryStatus::Completed], true);
        $driverLocation = $isDelivered ? null : $delivery->latestDriverLocation();
        $driverDistanceKm = $driverLocation ? $delivery->driverDistanceToDropoffKm() : null;
        $pickedUpAt = $delivery->trackingLogs->filter(fn ($log) => strtoupper($log->status) === 'PICKED_UP')->min('logged_at');
        $arrivedAt = $delivery->trackingLogs->filter(fn ($log) => strtoupper($log->status) === 'COMPLETED')->min('logged_at');
        $photoUrl = $delivery->driverPhotoUrl();
        $timezone = config('app.timezone');
        $subtitle = match (true) {
            $isDelivered => 'Kopi pilihanmu sudah sampai. Terima kasih sudah memesan.',
            $hasFailed => 'Pengiriman dibatalkan Lalamove. Admin kami akan menindaklanjutinya.',
            $isPickedUp => 'Kopi pilihanmu sedang dalam perjalanan bersama Lalamove.',
            default => 'Lalamove sedang menyiapkan driver untuk menjemput kopimu.',
        };
    @endphp

    <div class="site-container track-page">
        <nav class="breadcrumb" aria-label="Jejak halaman">
            <ol>
                <li><a href="{{ route('orders.track') }}">Cek pesanan</a></li>
                <li><a href="{{ route('orders.show', $order->code) }}">{{ $order->code }}</a></li>
                <li><span aria-current="page">Lacak pengiriman</span></li>
            </ol>
        </nav>

        <div class="track-page__head">
            <div class="track-page__heading">
                <h1 class="status-page__title">Lacak pengiriman</h1>
                <p class="muted">{{ $subtitle }}</p>
            </div>
            <a href="{{ route('orders.show', $order->code) }}" class="btn btn--secondary btn--sm">Kembali ke pesanan</a>
        </div>

        <div class="status-page__grid">
            <div class="track-page__main">
                <section class="status-card track-map-card" aria-labelledby="track-heading">
                    <div class="track-map-card__head">
                        <div class="status-card__heading">
                            <h2 id="track-heading" class="status-card__subtitle">Pesanan {{ $order->code }}</h2>
                            <p class="status-card__note">Lalamove {{ $vehicle }}</p>
                        </div>
                        <p class="badge badge--{{ $badge['tone'] }}" data-order-status>{{ $badge['label'] }}</p>
                    </div>

                    <div
                        class="track-map"
                        data-tracking-map
                        data-warehouse-lat="{{ config('services.warehouse.lat') }}"
                        data-warehouse-lng="{{ config('services.warehouse.lng') }}"
                        data-dropoff-lat="{{ $delivery->dropoff_lat }}"
                        data-dropoff-lng="{{ $delivery->dropoff_lng }}"
                        @if ($driverLocation)
                            data-driver-lat="{{ $driverLocation->lat }}"
                            data-driver-lng="{{ $driverLocation->lng }}"
                        @endif
                        data-icon-store="{{ asset('images/brand/icon-store-ink.svg') }}"
                        data-icon-pin="{{ asset('images/brand/icon-map-pin-ink.svg') }}"
                        data-icon-car="{{ asset('images/brand/icon-car.svg') }}"
                        @unless ($isDelivered || $hasFailed) data-auto-refresh @endunless
                        role="img"
                        aria-label="Peta rute dari Fakoe Kopi ke alamat tujuan{{ $driverLocation ? ', dengan posisi kurir terakhir' : '' }}"
                    >
                        <p class="track-map__fallback">Peta tampil bila JavaScript aktif.</p>
                    </div>

                    <div class="track-map-card__foot" data-driver-location>
                        <img src="{{ asset('images/brand/icon-map-pin-ink.svg') }}" alt="" width="24" height="24">
                        <div class="status-card__heading">
                            @if ($isDelivered)
                                <p class="track-strong">Paket sudah sampai di alamat tujuan</p>
                                @if ($arrivedAt)
                                    <p class="status-card__note">Tiba pukul {{ $arrivedAt->timezone($timezone)->format('H.i') }}</p>
                                @endif
                            @elseif ($driverLocation)
                                <p class="track-strong">
                                    {{ $driverDistanceKm !== null ? 'Sekitar '.Illuminate\Support\Number::format($driverDistanceKm, precision: 1, locale: 'id').' km dari alamat tujuan' : 'Posisi kurir terakhir' }}
                                </p>
                                <p class="status-card__note">Posisi diperbarui pukul {{ $driverLocation->logged_at->timezone($timezone)->format('H.i') }}</p>
                            @else
                                <p class="track-strong">Posisi kurir belum tersedia</p>
                                <p class="status-card__note">Muncul di peta begitu Lalamove mengirim lokasi driver.</p>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="status-card track-history" aria-labelledby="history-heading">
                    <h2 id="history-heading" class="status-card__subtitle">Perjalanan paketmu</h2>

                    @if ($logs->isEmpty())
                        <p class="status-card__note">Riwayat muncul begitu Lalamove mengirim kabar terbaru.</p>
                    @else
                        <ol class="track-events">
                            @foreach ($logs as $log)
                                @php
                                    $isLive = $loop->first && ! $isDelivered && ! $hasFailed;
                                @endphp
                                <li class="track-event" data-tracking-log>
                                    <time class="track-event__time" datetime="{{ $log->logged_at->toIso8601String() }}">{{ $log->logged_at->timezone($timezone)->format('H.i') }}</time>
                                    <span @class(['track-event__marker', 'track-event__marker--live' => $isLive]) aria-hidden="true">
                                        <img src="{{ asset($isLive ? 'images/brand/icon-car-sm.svg' : 'images/brand/icon-check-ink.svg') }}" alt="" @if ($isLive) width="16.5" height="13.9167" @else width="20" height="20" @endif>
                                    </span>
                                    <div class="status-card__heading">
                                        <p class="track-strong">{{ $log->customerTitle() }}</p>
                                        @if ($log->customerDescription())
                                            <p class="status-card__note">{{ $log->customerDescription() }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>

            <div class="status-page__side">
                <section class="track-eta" aria-labelledby="eta-heading">
                    <h2 id="eta-heading" class="track-eta__label">
                        <img src="{{ asset('images/brand/icon-clock-ink.svg') }}" alt="" width="20" height="20">
                        {{ $isDelivered ? 'Tiba' : 'Estimasi tiba' }}
                    </h2>
                    @if ($isDelivered && $arrivedAt)
                        <p class="track-eta__value">{{ $arrivedAt->timezone($timezone)->format('H.i') }}</p>
                        <p class="track-eta__sub">{{ $arrivedAt->timezone($timezone)->translatedFormat('j F Y') }}</p>
                    @elseif ($delivery->share_link && ! $hasFailed)
                        <p class="track-eta__sub">Estimasi tiba dan posisi langsung driver ada di halaman pelacakan Lalamove.</p>
                        <a href="{{ $delivery->share_link }}" target="_blank" rel="noopener" class="btn btn--secondary btn--sm">Buka pelacakan Lalamove</a>
                    @else
                        <p class="track-eta__sub">Estimasi tiba muncul setelah driver ditemukan.</p>
                    @endif
                    <p class="status-card__note">Waktu dapat berubah mengikuti kondisi jalan.</p>
                </section>

                <section class="status-card track-driver" aria-labelledby="driver-heading" data-driver-info>
                    <h2 id="driver-heading" class="status-card__subtitle">Lalamove, {{ $vehicle }}</h2>
                    @if ($delivery->driver_name)
                        <div class="track-driver__row">
                            @if ($photoUrl)
                                <img class="track-driver__photo" src="{{ $photoUrl }}" alt="Foto driver {{ $delivery->driver_name }}" width="72" height="72" loading="lazy" referrerpolicy="no-referrer">
                            @else
                                <span class="track-driver__photo track-driver__photo--initials" aria-hidden="true">{{ Illuminate\Support\Str::of($delivery->driver_name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}</span>
                            @endif
                            <div class="status-card__heading">
                                <p class="status-card__note">{{ $delivery->driver_name }}</p>
                                @if ($delivery->driver_phone)
                                    <a href="tel:{{ $delivery->driver_phone }}" class="track-strong track-driver__phone">{{ $delivery->driver_phone }}</a>
                                @endif
                                @if ($delivery->plate)
                                    <p class="status-card__note">Plat {{ $delivery->plate }}</p>
                                @endif
                            </div>
                        </div>
                    @else
                        <p class="status-card__note">{{ $hasFailed ? 'Belum ada driver untuk pengiriman ini.' : 'Lalamove sedang mencarikan driver. Nama dan nomornya muncul di sini.' }}</p>
                    @endif
                </section>

                <section class="status-card track-route" aria-labelledby="route-heading">
                    <h2 id="route-heading" class="status-card__subtitle">Dari gudang ke pintumu</h2>
                    <div class="track-route__stop">
                        <img src="{{ asset('images/brand/icon-store-ink.svg') }}" alt="" width="22" height="22">
                        <div class="status-card__heading">
                            <p class="track-route__label">Titik jemput</p>
                            <p class="track-strong">Fakoe Kopi</p>
                            <p class="status-card__note">{{ $pickedUpAt ? 'Paket sudah dijemput pukul '.$pickedUpAt->timezone($timezone)->format('H.i') : 'Menunggu dijemput driver' }}</p>
                        </div>
                    </div>
                    <div class="track-route__stop">
                        <img src="{{ asset('images/brand/icon-map-pin-ink.svg') }}" alt="" width="22" height="22">
                        <div class="status-card__heading">
                            <p class="track-route__label">Alamat tujuan</p>
                            <p class="track-strong">{{ $order->customer_name }}</p>
                            <p class="status-card__note">{{ $delivery->dropoff_address }}</p>
                        </div>
                    </div>
                </section>

                @include('orders._summary')
            </div>
        </div>
    </div>
</x-layouts.public>
