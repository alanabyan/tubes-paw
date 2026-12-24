<x-layouts.panel :title="'Pesanan '.$order->code">
    @php
        $status = $order->status;
        $isPickup = $order->delivery_type === App\Enums\DeliveryType::Pickup;
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-col gap-1">
            <a href="{{ route('admin.orders.index') }}" class="text-sm text-stone-500 hover:text-kopi-900">&larr; Semua pesanan</a>
            <h2 class="font-mono text-2xl font-semibold tracking-tight text-kopi-950">{{ $order->code }}</h2>
            <p class="text-sm text-stone-500">Dibuat {{ $order->created_at->translatedFormat('j F Y, H:i') }} WIB · {{ $order->delivery_type->label() }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @if ($order->hasPaymentReceipt())
                <a href="{{ route('admin.orders.receipt', $order) }}" class="inline-flex w-fit items-center gap-2 rounded-lg bg-white px-3 py-1.5 text-sm font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-50" data-receipt-download>
                    <svg viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.69L6.28 8.47a.75.75 0 0 0-1.06 1.06l4.25 4.25a.75.75 0 0 0 1.06 0l4.25-4.25a.75.75 0 1 0-1.06-1.06l-2.97 2.97V2.75Z"/><path d="M3.5 13.75a.75.75 0 0 0-1.5 0v1.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-1.5a.75.75 0 0 0-1.5 0v1.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-1.5Z"/></svg>
                    Download bukti bayar (PDF)
                </a>
            @endif
            <x-order-status :order="$order" class="text-sm" />
        </div>
    </div>

    @foreach (['order', 'courier'] as $errorKey)
        @error($errorKey)
            <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100" role="alert">{{ $message }}</p>
        @enderror
    @endforeach

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <div class="flex flex-col gap-6">
            {{-- Tindakan sesuai status (PRD A10, Aturan 16 & 17) --}}
            @if ($isPickup && $status === App\Enums\OrderStatus::Paid)
                <section class="flex flex-col gap-3 rounded-2xl bg-sky-50 p-5 ring-1 ring-sky-100" data-order-action="ready">
                    <h3 class="font-semibold text-sky-950">Siapkan barang</h3>
                    <p class="text-sm text-sky-900">Pesanan sudah lunas. Siapkan barang di gudang, lalu tandai siap diambil supaya pelanggan tahu bisa datang.</p>
                    <form method="POST" action="{{ route('admin.orders.ready', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Tandai siap diambil</button>
                    </form>
                </section>
            @elseif ($isPickup && $status === App\Enums\OrderStatus::ReadyForPickup)
                <section class="flex flex-col gap-4 rounded-2xl bg-sky-50 p-5 ring-1 ring-sky-100" data-order-action="picked-up">
                    <div class="flex flex-col gap-1">
                        <h3 class="font-semibold text-sky-950">Serahkan barang</h3>
                        <p class="text-sm text-sky-900">Minta pengambil menyebutkan kode pesanan serta nama atau no. HP pemesan, lalu ketik di bawah. Jangan menyalin dari layar ini.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.orders.picked-up', $order) }}" class="grid gap-4 sm:grid-cols-2">
                        @csrf
                        @method('PATCH')
                        <x-form.input name="code" label="Kode pesanan dari pengambil" autocomplete="off" maxlength="30" required class="font-mono uppercase" />
                        <x-form.input name="contact" label="Nama atau no. HP pengambil" autocomplete="off" maxlength="150" required />
                        <div class="sm:col-span-2">
                            <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Tandai sudah diambil</button>
                        </div>
                    </form>
                </section>
            @elseif ($status === App\Enums\OrderStatus::PickedUp)
                <p class="rounded-2xl bg-emerald-50 p-5 text-sm text-emerald-800 ring-1 ring-emerald-100">
                    Diserahkan {{ $order->picked_up_at?->translatedFormat('j F Y, H:i') }} WIB oleh {{ $order->handledBy?->name ?? 'admin' }}.
                </p>
            @elseif (App\Actions\QuoteCourier::isBookable($order))
                @php($isRebooking = $order->delivery->status !== App\Enums\DeliveryStatus::NotBooked)
                <section class="flex flex-col gap-4 rounded-2xl bg-sky-50 p-5 ring-1 ring-sky-100" data-order-action="courier">
                    <div class="flex flex-col gap-1">
                        <h3 class="font-semibold text-sky-950">{{ $isRebooking ? 'Pesan ulang kurir Lalamove' : 'Pesan kurir Lalamove' }}</h3>
                        @if ($isRebooking)
                            <p class="text-sm font-medium text-red-700">Order Lalamove sebelumnya {{ Str::lower($order->delivery->status->label()) }}. Barang belum terkirim.</p>
                        @endif
                        <p class="text-sm text-sky-900">Cek ongkir aktual dulu. Lalamove bisa memberi harga berbeda dari ongkir yang dibayar pelanggan saat checkout.</p>
                    </div>

                    @if ($courierQuote)
                        @php($difference = $courierQuote['fee'] - $order->delivery_fee)
                        <dl class="grid gap-3 rounded-xl bg-white p-4 text-sm ring-1 ring-sky-100 sm:grid-cols-3" data-courier-quote>
                            <div>
                                <dt class="text-xs text-stone-500">Dibayar pelanggan</dt>
                                <dd class="font-semibold tabular-nums"><x-rupiah :value="$order->delivery_fee" /></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-stone-500">Biaya aktual sekarang</dt>
                                <dd class="font-semibold tabular-nums"><x-rupiah :value="$courierQuote['fee']" /></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-stone-500">Selisih</dt>
                                <dd @class([
                                    'font-semibold tabular-nums',
                                    'text-red-700' => $difference > 0,
                                    'text-emerald-700' => $difference < 0,
                                ])>
                                    @if ($difference === 0)
                                        Sama
                                    @else
                                        {{ $difference > 0 ? 'Lebih mahal' : 'Lebih murah' }} <x-rupiah :value="abs($difference)" />
                                    @endif
                                </dd>
                            </div>
                        </dl>
                        <p class="text-xs text-sky-900">
                            Harga berlaku sampai {{ Illuminate\Support\Carbon::parse($courierQuote['expires_at'])->timezone(config('app.timezone'))->translatedFormat('H:i') }} WIB.
                            Bila lewat, sistem otomatis meminta harga baru saat Anda menekan pesan.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.orders.courier.book', $order) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Pesan kurir sekarang</button>
                            </form>
                            <form method="POST" action="{{ route('admin.orders.courier.quote', $order) }}">
                                @csrf
                                <button type="submit" class="rounded-lg px-4 py-2 text-sm font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-white">Cek ulang ongkir</button>
                            </form>
                        </div>
                    @else
                        <form method="POST" action="{{ route('admin.orders.courier.quote', $order) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Cek ongkir aktual</button>
                        </form>
                    @endif
                </section>
            @elseif ($status === App\Enums\OrderStatus::Shipping)
                <p class="rounded-2xl bg-sky-50 p-5 text-sm text-sky-900 ring-1 ring-sky-100">
                    Kurir sudah dipesan{{ $order->delivery?->bookedBy ? ' oleh '.$order->delivery->bookedBy->name : '' }}. Status diperbarui otomatis lewat webhook Lalamove.
                </p>
            @elseif ($status === App\Enums\OrderStatus::Delivered)
                <p class="rounded-2xl bg-emerald-50 p-5 text-sm text-emerald-800 ring-1 ring-emerald-100">Lalamove melaporkan pesanan sudah sampai.</p>
            @elseif ($status === App\Enums\OrderStatus::NeedsRefund)
                <section class="flex flex-col gap-3 rounded-2xl bg-red-50 p-5 ring-1 ring-red-100" data-order-action="refund">
                    <h3 class="font-semibold text-red-950">Kembalikan dana</h3>
                    <p class="text-sm text-red-800">
                        Pembayaran sudah diterima, tetapi pesanan tidak bisa diproses. Hubungi pelanggan di {{ $order->phone }}, kembalikan dananya lewat dashboard Midtrans, lalu tandai di sini. Tombol ini hanya mencatat, tidak mengirim uang.
                    </p>
                    <form method="POST" action="{{ route('admin.orders.refunded', $order) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Tandai dana sudah dikembalikan</button>
                    </form>
                </section>
            @elseif ($status === App\Enums\OrderStatus::Refunded)
                <p class="rounded-2xl bg-stone-50 p-5 text-sm text-stone-700 ring-1 ring-stone-200">
                    Dana sudah dikembalikan ke pelanggan, dicatat oleh {{ $order->handledBy?->name ?? 'admin' }}.
                </p>
            @endif

            <section class="flex flex-col gap-2 rounded-2xl bg-white p-5 text-sm ring-1 ring-kopi-100">
                <h3 class="font-semibold text-kopi-950">Data pemesan</h3>
                <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                    <dt class="text-stone-500">Nama</dt>
                    <dd>{{ $order->customer_name }}</dd>
                    <dt class="text-stone-500">No. HP</dt>
                    <dd><a href="tel:{{ $order->phone }}" class="text-kopi-800 hover:underline">{{ $order->phone }}</a></dd>
                    <dt class="text-stone-500">Email</dt>
                    <dd>{{ $order->email }}</dd>
                    @if ($status === App\Enums\OrderStatus::PendingPayment)
                        <dt class="text-stone-500">Batas bayar</dt>
                        <dd>{{ $order->expires_at->translatedFormat('j F Y, H:i') }} WIB</dd>
                    @endif
                </dl>
            </section>

            @if ($order->delivery)
                <section class="flex flex-col gap-2 rounded-2xl bg-white p-5 text-sm ring-1 ring-kopi-100" data-delivery-info>
                    <h3 class="font-semibold text-kopi-950">Pengiriman</h3>
                    <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                        <dt class="text-stone-500">Alamat antar</dt>
                        <dd>{{ $order->delivery->dropoff_address }}</dd>
                        <dt class="text-stone-500">Titik peta</dt>
                        <dd>
                            <a href="https://www.google.com/maps?q={{ $order->delivery->dropoff_lat }},{{ $order->delivery->dropoff_lng }}" target="_blank" rel="noopener" class="font-mono text-kopi-800 hover:underline">
                                {{ $order->delivery->dropoff_lat }}, {{ $order->delivery->dropoff_lng }}
                            </a>
                        </dd>
                        <dt class="text-stone-500">Kendaraan</dt>
                        <dd>{{ App\Services\DeliveryVehicle::label($order->delivery->service_type) }}</dd>
                        <dt class="text-stone-500">Ongkir dibayar</dt>
                        <dd class="tabular-nums"><x-rupiah :value="$order->delivery_fee" /></dd>
                        @if ($order->delivery->fee !== null)
                            <dt class="text-stone-500">Biaya Lalamove</dt>
                            <dd class="tabular-nums"><x-rupiah :value="$order->delivery->fee" /></dd>
                        @endif
                        <dt class="text-stone-500">Status kurir</dt>
                        <dd>{{ $order->delivery->status->label() }}</dd>
                        @if ($order->delivery->lalamove_order_id)
                            <dt class="text-stone-500">ID order Lalamove</dt>
                            <dd class="font-mono">{{ $order->delivery->lalamove_order_id }}</dd>
                        @endif
                        @if ($order->delivery->share_link)
                            <dt class="text-stone-500">Lacak</dt>
                            <dd><a href="{{ $order->delivery->share_link }}" target="_blank" rel="noopener" class="font-medium text-kopi-800 hover:underline">Buka link pelacakan Lalamove</a></dd>
                        @endif
                    </dl>
                </section>

                @if ($order->delivery->lalamove_order_id)
                    <x-delivery-tracking :delivery="$order->delivery" for-admin />
                @endif
            @endif

            <section class="flex flex-col gap-2 rounded-2xl bg-white p-5 text-sm ring-1 ring-kopi-100">
                <h3 class="font-semibold text-kopi-950">Riwayat pembayaran</h3>
                @if ($order->payments->isEmpty())
                    <p class="text-stone-500">Pelanggan belum membuat Virtual Account.</p>
                @else
                    <ul class="flex flex-col divide-y divide-kopi-100">
                        @foreach ($order->payments as $payment)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>
                                    VA {{ $payment->bank->label() }}
                                    @if ($payment->va_number)
                                        <span class="font-mono text-stone-600">{{ $payment->va_number }}</span>
                                    @endif
                                    <span class="block text-xs text-stone-500">{{ $payment->midtrans_order_id }} · {{ $payment->created_at->translatedFormat('j M Y, H:i') }}</span>
                                </span>
                                <span class="text-xs font-medium text-stone-700">{{ $payment->status->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
            <h3 class="font-semibold text-kopi-950">Rincian pesanan</h3>

            <ul class="flex flex-col gap-3 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4">
                        <span>
                            <span class="font-medium text-kopi-950">{{ $item->product->name }}</span><br>
                            <span class="text-stone-500"><x-kg :value="$item->qty_kg" /> × <x-rupiah :value="$item->price_per_kg" /></span>
                        </span>
                        <span class="shrink-0 tabular-nums"><x-rupiah :value="$item->subtotal" /></span>
                    </li>
                @endforeach
            </ul>

            <dl class="flex flex-col gap-2 border-t border-kopi-100 pt-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-stone-600">Subtotal</dt>
                    <dd class="tabular-nums"><x-rupiah :value="$order->subtotal" /></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-stone-600">Ongkir</dt>
                    <dd class="tabular-nums"><x-rupiah :value="$order->delivery_fee" /></dd>
                </div>
                <div class="flex items-baseline justify-between border-t border-kopi-100 pt-2">
                    <dt class="font-medium text-kopi-950">Total</dt>
                    <dd class="text-lg font-semibold text-kopi-900 tabular-nums"><x-rupiah :value="$order->total" /></dd>
                </div>
            </dl>
        </aside>
    </div>
</x-layouts.panel>
