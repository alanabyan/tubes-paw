<x-layouts.public :title="'Pesanan '.$order->code">
    @php
        $status = $order->status;
        $awaitingPayment = $order->isAwaitingPayment();
        $paymentWindowOver = $status === App\Enums\OrderStatus::PendingPayment && ! $awaitingPayment;
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex flex-col gap-1">
            <p class="text-sm text-stone-500">Kode pesanan</p>
            <h1 class="font-mono text-3xl font-semibold tracking-tight text-kopi-950">{{ $order->code }}</h1>
            <p class="text-sm text-stone-500">Dibuat {{ $order->created_at->translatedFormat('j F Y, H:i') }} WIB · {{ $order->delivery_type->label() }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if ($order->hasPaymentReceipt())
                <a href="{{ route('orders.receipt', $order->code) }}" class="inline-flex w-fit items-center gap-2 rounded-lg bg-white px-3 py-1.5 text-sm font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-50" data-receipt-download>
                    <svg viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.69L6.28 8.47a.75.75 0 0 0-1.06 1.06l4.25 4.25a.75.75 0 0 0 1.06 0l4.25-4.25a.75.75 0 1 0-1.06-1.06l-2.97 2.97V2.75Z"/><path d="M3.5 13.75a.75.75 0 0 0-1.5 0v1.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-1.5a.75.75 0 0 0-1.5 0v1.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-1.5Z"/></svg>
                    Download bukti bayar (PDF)
                </a>
            @endif
            <span @class([
                'w-fit rounded-full px-3 py-1 text-sm font-medium',
                'bg-amber-100 text-amber-900' => $awaitingPayment,
                'bg-stone-200 text-stone-700' => $paymentWindowOver || in_array($status, [App\Enums\OrderStatus::Expired, App\Enums\OrderStatus::Failed], true),
                'bg-red-100 text-red-800' => $status === App\Enums\OrderStatus::NeedsRefund,
                'bg-emerald-100 text-emerald-800' => ! $awaitingPayment && ! $paymentWindowOver && ! in_array($status, [App\Enums\OrderStatus::Expired, App\Enums\OrderStatus::Failed, App\Enums\OrderStatus::NeedsRefund], true),
            ]) data-order-status>
                {{ $paymentWindowOver ? App\Enums\OrderStatus::Expired->label() : $status->label() }}
            </span>
        </div>
    </div>

    <p class="rounded-lg bg-kopi-100/60 px-4 py-3 text-sm text-kopi-900">
        Simpan kode pesanan ini. Untuk membuka halaman ini lagi, pakai menu <strong>Cek pesanan</strong> dengan kode ini dan no. HP atau email Anda.
    </p>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
        <div class="flex flex-col gap-6">
            @if ($awaitingPayment && $payment)
                <section
                    class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100"
                    aria-labelledby="va-heading"
                    data-payment-watch
                    data-status-url="{{ route('orders.status', $order->code) }}"
                    data-current-status="{{ $order->status->value }}"
                    data-expires-at="{{ $order->expires_at->toIso8601String() }}"
                >
                    <h2 id="va-heading" class="text-lg font-semibold text-kopi-950">Bayar lewat Virtual Account {{ $payment->bank->label() }}</h2>

                    <div class="flex flex-col gap-1">
                        <span class="text-xs text-stone-500">Nomor Virtual Account</span>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="font-mono text-2xl font-semibold tracking-wider text-kopi-950 tabular-nums" data-va-number>{{ $payment->va_number }}</span>
                            <button type="button" class="rounded-lg bg-kopi-100 px-3 py-1.5 text-sm font-medium text-kopi-900 transition hover:bg-kopi-200" data-copy="{{ $payment->va_number }}" data-copied-label="Tersalin">Salin</button>
                        </div>
                    </div>

                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-stone-500">Jumlah yang harus dibayar</dt>
                            <dd class="text-xl font-semibold text-kopi-900 tabular-nums"><x-rupiah :value="$order->total" /></dd>
                        </div>
                        <div>
                            <dt class="text-xs text-stone-500">Bayar sebelum</dt>
                            <dd class="text-xl font-semibold text-kopi-900">{{ $payment->expires_at->translatedFormat('j F Y, H:i') }} WIB</dd>
                        </div>
                    </dl>

                    <ol class="list-inside list-decimal text-sm text-stone-600">
                        <li>Buka m-banking, ATM, atau internet banking {{ $payment->bank->label() }}.</li>
                        <li>Pilih menu transfer ke Virtual Account, lalu masukkan nomor di atas.</li>
                        <li>Pastikan jumlahnya sama persis, lalu selesaikan pembayaran.</li>
                    </ol>

                    <p class="flex items-center gap-2 text-xs text-stone-500" role="status" data-payment-watch-status>
                        <span class="relative flex size-2" aria-hidden="true">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-amber-400 opacity-75 motion-reduce:animate-none"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-amber-500"></span>
                        </span>
                        Menunggu pembayaran. Halaman ini diperbarui otomatis begitu pembayaran diterima.
                    </p>
                </section>
            @elseif ($awaitingPayment)
                <form method="POST" action="{{ route('orders.pay', $order->code) }}" class="flex flex-col gap-4">
                    @csrf
                    <x-bank-picker :banks="$banks" />
                    <div class="flex flex-col gap-2 rounded-2xl bg-white p-5 ring-1 ring-kopi-100 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-stone-600">Bayar sebelum <strong>{{ $order->expires_at->translatedFormat('j F Y, H:i') }} WIB</strong>.</p>
                        <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-kopi-900">Buat Virtual Account</button>
                    </div>
                </form>
            @elseif ($paymentWindowOver || $status === App\Enums\OrderStatus::Expired)
                <p class="rounded-2xl bg-stone-100 p-5 text-sm text-stone-700">
                    Batas waktu pembayaran sudah habis dan stok yang disisihkan sudah dilepas. Silakan buat pesanan baru dari <a href="{{ route('catalog.index') }}" class="font-medium text-kopi-800 underline">katalog</a>.
                </p>
            @elseif ($status === App\Enums\OrderStatus::Failed)
                <p class="rounded-2xl bg-stone-100 p-5 text-sm text-stone-700">Pembayaran gagal. Silakan buat pesanan baru.</p>
            @elseif ($status === App\Enums\OrderStatus::NeedsRefund)
                <p class="rounded-2xl bg-red-50 p-5 text-sm text-red-800 ring-1 ring-red-100">
                    Pembayaran Anda sudah kami terima, tetapi stok ternyata tidak mencukupi. Admin akan menghubungi Anda untuk pengembalian dana.
                </p>
            @elseif ($status === App\Enums\OrderStatus::Paid)
                <p class="rounded-2xl bg-emerald-50 p-5 text-sm text-emerald-800 ring-1 ring-emerald-100">
                    Pembayaran diterima. Kami sedang menyiapkan pesanan Anda
                    {{ $order->delivery_type === App\Enums\DeliveryType::Pickup ? 'dan akan memberi kabar saat siap diambil.' : 'untuk dikirim.' }}
                </p>
            @elseif ($status === App\Enums\OrderStatus::Shipping)
                <p class="rounded-2xl bg-sky-50 p-5 text-sm font-medium text-sky-900 ring-1 ring-sky-100">Pesanan sedang dikirim lewat Lalamove.</p>
            @elseif ($status === App\Enums\OrderStatus::Delivered)
                <p class="rounded-2xl bg-emerald-50 p-5 text-sm text-emerald-800 ring-1 ring-emerald-100">Pesanan sudah sampai. Terima kasih!</p>
            @elseif ($status === App\Enums\OrderStatus::ReadyForPickup)
                <div class="flex flex-col gap-1 rounded-2xl bg-emerald-50 p-5 text-sm text-emerald-800 ring-1 ring-emerald-100">
                    <p class="font-medium">Pesanan siap diambil.</p>
                    <p>Datang ke gudang dan sebutkan kode pesanan beserta nama atau no. HP pemesan.</p>
                    @if (config('services.warehouse.address'))
                        <p>Gudang: {{ config('services.warehouse.address') }}</p>
                    @endif
                </div>
            @elseif ($status === App\Enums\OrderStatus::PickedUp)
                <p class="rounded-2xl bg-emerald-50 p-5 text-sm text-emerald-800 ring-1 ring-emerald-100">
                    Pesanan sudah diambil{{ $order->picked_up_at ? ' pada '.$order->picked_up_at->translatedFormat('j F Y, H:i').' WIB' : '' }}. Terima kasih!
                </p>
            @endif

            <section class="flex flex-col gap-2 rounded-2xl bg-white p-5 text-sm ring-1 ring-kopi-100">
                <h2 class="text-lg font-semibold text-kopi-950">Data pemesan</h2>
                <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                    <dt class="text-stone-500">Nama</dt>
                    <dd>{{ $order->customer_name }}</dd>
                    <dt class="text-stone-500">No. HP</dt>
                    <dd>{{ $order->phone }}</dd>
                    <dt class="text-stone-500">Email</dt>
                    <dd>{{ $order->email }}</dd>
                    @if ($order->delivery_type === App\Enums\DeliveryType::Pickup && config('services.warehouse.address'))
                        <dt class="text-stone-500">Ambil di</dt>
                        <dd>{{ config('services.warehouse.address') }}</dd>
                    @endif
                </dl>
            </section>

            @if ($order->delivery)
                <section class="flex flex-col gap-2 rounded-2xl bg-white p-5 text-sm ring-1 ring-kopi-100" data-delivery-info>
                    <h2 class="text-lg font-semibold text-kopi-950">Pengiriman</h2>
                    <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                        <dt class="text-stone-500">Alamat antar</dt>
                        <dd>{{ $order->delivery->dropoff_address }}</dd>
                        <dt class="text-stone-500">Kendaraan</dt>
                        <dd>{{ App\Services\DeliveryVehicle::label($order->delivery->service_type) }}</dd>
                        <dt class="text-stone-500">Status kurir</dt>
                        <dd>{{ $order->delivery->status->label() }}</dd>
                    </dl>
                    @if ($order->delivery->status === App\Enums\DeliveryStatus::NotBooked)
                        <p class="text-xs text-stone-500">Kurir Lalamove dipesan oleh admin setelah pembayaran diterima.</p>
                    @endif
                </section>

                @if ($order->delivery->lalamove_order_id)
                    <x-delivery-tracking :delivery="$order->delivery" />
                @endif
            @endif
        </div>

        <aside class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
            <h2 class="text-lg font-semibold text-kopi-950">Rincian pesanan</h2>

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
                    <dd class="text-xl font-semibold text-kopi-900 tabular-nums"><x-rupiah :value="$order->total" /></dd>
                </div>
            </dl>
        </aside>
    </div>
</x-layouts.public>
