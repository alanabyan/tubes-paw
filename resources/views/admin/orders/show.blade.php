@php
    $status = $order->status;
    $delivery = $order->delivery;
    $isPickup = $order->delivery_type === App\Enums\DeliveryType::Pickup;
    $distanceKm = $delivery?->distanceFromWarehouseKm();
    $previousPayments = $order->payments->reject(fn ($payment) => $payment->is($order->paidPayment));
@endphp

{{-- Detail pesanan (desain Figma "Pesanan · Detail"): langkah pesanan, tindakan sekarang, barang, lalu data pendukung di kanan. --}}
<x-layouts.panel
    :title="'Pesanan '.$order->code"
    :heading="$order->customer_name"
    :subtitle="$order->code.', '.($isPickup ? 'ambil di tempat' : 'antar dengan Lalamove')"
>
    <x-slot:back><a href="{{ route('admin.orders.index') }}">Semua pesanan</a></x-slot:back>
    <x-slot:badge><x-order-status :order="$order" /></x-slot:badge>

    @if ($order->hasPaymentReceipt())
        <x-slot:actions>
            <a href="{{ route('admin.orders.receipt', $order) }}" class="btn btn--secondary btn--sm" data-receipt-download>Unduh bukti bayar (PDF)</a>
        </x-slot:actions>
    @endif

    @if ($steps !== [])
        <ol class="order-progress" aria-label="Langkah pesanan">
            @foreach ($steps as $step)
                <li class="order-progress__step is-{{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                    <span class="order-progress__label">{{ $step['label'] }}</span>
                    @if ($step['state'] === 'current')
                        <span class="order-progress__time">Langkah sekarang</span>
                    @elseif ($step['time'])
                        <time class="order-progress__time" datetime="{{ $step['time']->toIso8601String() }}">{{ $step['time']->timezone(config('app.timezone'))->translatedFormat('j M, H.i') }}</time>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif

    <div class="order-detail">
        <div class="order-detail__main">
            @foreach (['order', 'courier'] as $errorKey)
                @error($errorKey)
                    <p class="site-flash site-flash--error" role="alert">{{ $message }}</p>
                @enderror
            @endforeach

            {{-- Tindakan sesuai status (PRD A10, Aturan 16, 17 & 19) --}}
            @if ($isPickup && $status === App\Enums\OrderStatus::Paid)
                <section class="order-action" aria-labelledby="action-heading" data-order-action="ready">
                    <h2 id="action-heading">Siapkan barang</h2>
                    <p>Siapkan barang di gudang, lalu tandai siap diambil. Pelanggan langsung mendapat email berisi alamat gudang.</p>
                    <form method="POST" action="{{ route('admin.orders.ready', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn--primary">Tandai siap diambil</button>
                    </form>
                </section>
            @elseif ($isPickup && $status === App\Enums\OrderStatus::ReadyForPickup)
                <section class="order-action" aria-labelledby="action-heading" data-order-action="picked-up">
                    <h2 id="action-heading">Serahkan barang</h2>
                    <p>Minta pengambil menyebutkan kode pesanan serta nama atau no. HP pemesan, lalu ketik di bawah. Jangan menyalin dari layar ini.</p>
                    <form method="POST" action="{{ route('admin.orders.picked-up', $order) }}" class="order-action__form">
                        @csrf
                        @method('PATCH')
                        <x-site.field name="code" label="Kode pesanan dari pengambil" autocomplete="off" maxlength="30" required />
                        <x-site.field name="contact" label="Nama atau no. HP pengambil" autocomplete="off" maxlength="150" required />
                        <button type="submit" class="btn btn--primary">Tandai sudah diambil</button>
                    </form>
                    <form method="POST" action="{{ route('admin.orders.ready-email', $order) }}" class="order-action__resend">
                        @csrf
                        <p>Pelanggan belum menerima email siap diambil di {{ $order->email }}?</p>
                        <button type="submit" class="btn btn--secondary btn--sm">Kirim ulang email</button>
                    </form>
                </section>
            @elseif (App\Actions\QuoteCourier::isBookable($order))
                <section class="order-action" aria-labelledby="action-heading" data-order-action="courier">
                    <h2 id="action-heading">{{ $order->hasFailedCourier() ? 'Pesan ulang kurir Lalamove' : 'Pesan kurir Lalamove' }}</h2>
                    @if ($order->hasFailedCourier())
                        <p class="order-action__alert">Order Lalamove sebelumnya {{ Str::lower($delivery->status->label()) }}. Barang belum terkirim.</p>
                    @endif

                    @if ($courierQuote)
                        @php($difference = $courierQuote['fee'] - $order->delivery_fee)
                        <p>
                            @if ($difference === 0)
                                Ongkir sekarang sama dengan yang dibayar pelanggan.
                            @else
                                Ongkir sekarang <x-rupiah :value="abs($difference)" /> {{ $difference > 0 ? 'lebih mahal' : 'lebih murah' }} dari yang dibayar pelanggan.
                            @endif
                        </p>
                        <dl class="order-action__fees" data-courier-quote>
                            <div>
                                <dt>Biaya sekarang</dt>
                                <dd class="figure"><x-rupiah :value="$courierQuote['fee']" /></dd>
                            </div>
                            <div>
                                <dt>Dibayar pelanggan</dt>
                                <dd class="figure"><x-rupiah :value="$order->delivery_fee" /></dd>
                            </div>
                        </dl>
                        <div class="order-action__buttons">
                            <form method="POST" action="{{ route('admin.orders.courier.book', $order) }}">
                                @csrf
                                <button type="submit" class="btn btn--primary">Pesan kurir sekarang</button>
                            </form>
                            <form method="POST" action="{{ route('admin.orders.courier.quote', $order) }}">
                                @csrf
                                <button type="submit" class="btn btn--secondary">Cek ulang ongkir</button>
                            </form>
                        </div>
                        <p class="order-action__note">
                            Harga berlaku sampai {{ Illuminate\Support\Carbon::parse($courierQuote['expires_at'])->timezone(config('app.timezone'))->translatedFormat('H.i') }} WIB.
                            Bila lewat, sistem otomatis meminta harga baru saat Anda menekan pesan.
                        </p>
                    @else
                        <p>Cek ongkir aktual dulu. Lalamove bisa memberi harga berbeda dari ongkir yang dibayar pelanggan saat checkout.</p>
                        <form method="POST" action="{{ route('admin.orders.courier.quote', $order) }}">
                            @csrf
                            <button type="submit" class="btn btn--primary">Cek ongkir aktual</button>
                        </form>
                    @endif
                </section>
            @elseif ($status === App\Enums\OrderStatus::NeedsRefund)
                <section class="order-action" aria-labelledby="action-heading" data-order-action="refund">
                    <h2 id="action-heading">Kembalikan dana</h2>
                    <p>Pembayaran sudah diterima, tetapi pesanan tidak bisa diproses. Hubungi pelanggan di {{ $order->phone }}, kembalikan dananya lewat dashboard Midtrans, lalu tandai di sini.</p>
                    <form method="POST" action="{{ route('admin.orders.refunded', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn--primary">Tandai dana sudah dikembalikan</button>
                    </form>
                    <p class="order-action__note">Tombol ini hanya mencatat, tidak mengirim uang.</p>
                </section>
            @else
                <p class="order-note">
                    @if ($status === App\Enums\OrderStatus::PickedUp)
                        Diserahkan {{ $order->picked_up_at?->translatedFormat('j F Y, H.i') }} WIB oleh {{ $order->handledBy?->name ?? 'admin' }}.
                    @elseif ($status === App\Enums\OrderStatus::Shipping)
                        Kurir sudah dipesan{{ $delivery?->bookedBy ? ' oleh '.$delivery->bookedBy->name : '' }}. Statusnya diperbarui otomatis dari Lalamove.
                    @elseif ($status === App\Enums\OrderStatus::Delivered)
                        Lalamove melaporkan pesanan sudah sampai.
                    @elseif ($status === App\Enums\OrderStatus::Refunded)
                        Dana sudah dikembalikan ke pelanggan, dicatat oleh {{ $order->handledBy?->name ?? 'admin' }}.
                    @elseif ($order->isAwaitingPayment())
                        Menunggu pelanggan membayar sampai {{ $order->expires_at->translatedFormat('j F Y, H.i') }} WIB.
                    @elseif ($status === App\Enums\OrderStatus::Failed)
                        Pembayaran gagal. Tidak ada yang perlu dikerjakan.
                    @elseif ($status === App\Enums\OrderStatus::Paid)
                        Data pengiriman pesanan ini tidak ditemukan, jadi kurir belum bisa dipesan.
                    @else
                        Batas bayar lewat {{ $order->expires_at->translatedFormat('j F Y, H.i') }} WIB. Tidak ada yang perlu dikerjakan.
                    @endif
                </p>
            @endif

            <section class="order-section" aria-labelledby="goods-heading">
                <div class="order-section__head">
                    <h2 id="goods-heading">Barang</h2>
                    <strong><x-kg :value="$order->items->sum('qty_kg')" /></strong>
                </div>

                <ul class="order-goods">
                    @foreach ($order->items as $item)
                        <li>
                            @if ($item->product->thumbnailUrl())
                                <img src="{{ $item->product->thumbnailUrl() }}" width="56" height="56" alt="">
                            @else
                                <span class="order-goods__blank" aria-hidden="true"></span>
                            @endif
                            <div>
                                <p class="order-goods__name">{{ $item->product->name }}</p>
                                <p class="order-goods__price"><x-kg :value="$item->qty_kg" /> × <x-rupiah :value="$item->price_per_kg" /></p>
                            </div>
                            <x-rupiah :value="$item->subtotal" class="order-goods__subtotal" />
                        </li>
                    @endforeach
                </ul>

                <dl class="order-totals">
                    <div><dt>Subtotal</dt><dd><x-rupiah :value="$order->subtotal" /></dd></div>
                    @unless ($isPickup)
                        <div><dt>Ongkir</dt><dd><x-rupiah :value="$order->delivery_fee" /></dd></div>
                    @endunless
                    <div class="order-totals__sum"><dt>{{ $order->paidPayment ? 'Total dibayar' : 'Total' }}</dt><dd><x-rupiah :value="$order->total" /></dd></div>
                </dl>
            </section>

            @if ($delivery?->lalamove_order_id)
                <x-delivery-tracking :delivery="$delivery" />
            @endif
        </div>

        <aside class="order-detail__side" aria-label="Data pesanan">
            @if ($delivery)
                <section class="order-facts" data-delivery-info>
                    <h2>Pengiriman</h2>
                    <dl>
                        <div><dt>Alamat antar</dt><dd>{{ $delivery->dropoff_address }}</dd></div>
                        <div>
                            <dt>Titik peta</dt>
                            <dd>
                                <a href="https://www.google.com/maps?q={{ $delivery->dropoff_lat }},{{ $delivery->dropoff_lng }}" target="_blank" rel="noopener">{{ $delivery->dropoff_lat }}, {{ $delivery->dropoff_lng }}</a>
                            </dd>
                        </div>
                        @if ($distanceKm !== null)
                            <div><dt>Jarak</dt><dd>{{ Illuminate\Support\Number::format($distanceKm, maxPrecision: 1, locale: 'id') }} km dari gudang</dd></div>
                        @endif
                        <div><dt>Kendaraan</dt><dd>{{ App\Services\DeliveryVehicle::label($delivery->service_type) }}</dd></div>
                        <div><dt>Kurir</dt><dd>{{ $delivery->status->label() }}</dd></div>
                        @if ($delivery->driver_name)
                            <div data-driver-info>
                                <dt>Driver</dt>
                                <dd>
                                    {{ $delivery->driver_name }}{{ $delivery->plate ? ', plat '.$delivery->plate : '' }}
                                    @if ($delivery->driver_phone)
                                        <br><a href="tel:{{ $delivery->driver_phone }}">{{ $delivery->driver_phone }}</a>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        @if ($delivery->fee !== null)
                            <div><dt>Biaya Lalamove</dt><dd><x-rupiah :value="$delivery->fee" /></dd></div>
                        @endif
                        @if ($delivery->lalamove_order_id)
                            <div><dt>ID order Lalamove</dt><dd>{{ $delivery->lalamove_order_id }}</dd></div>
                        @endif
                    </dl>
                </section>
            @endif

            <section class="order-facts">
                <h2>Pemesan</h2>
                <dl>
                    <div><dt>No. HP</dt><dd><a href="tel:{{ $order->phone }}">{{ $order->phone }}</a></dd></div>
                    <div><dt>Email</dt><dd>{{ $order->email }}</dd></div>
                </dl>
            </section>

            <section class="order-facts">
                <h2>Pembayaran</h2>
                @if ($order->payments->isEmpty())
                    <p>Pelanggan belum membuat Virtual Account.</p>
                @else
                    <dl>
                        @if ($order->paidPayment)
                            <div><dt>Metode</dt><dd>Virtual Account {{ $order->paidPayment->bank->label() }}</dd></div>
                            @if ($order->paidPayment->va_number)
                                <div><dt>Nomor VA</dt><dd>{{ $order->paidPayment->va_number }}</dd></div>
                            @endif
                            <div><dt>Diterima</dt><dd>{{ $order->paidPayment->paid_at?->translatedFormat('j F Y, H.i') }} WIB</dd></div>
                            <div><dt>ID Midtrans</dt><dd>{{ $order->paidPayment->midtrans_order_id }}</dd></div>
                        @endif
                        @foreach ($previousPayments as $payment)
                            <div>
                                <dt>Virtual Account {{ $payment->bank->label() }}, {{ Str::lower($payment->status->label()) }}</dt>
                                <dd>{{ $payment->va_number ?? $payment->midtrans_order_id }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.panel>
