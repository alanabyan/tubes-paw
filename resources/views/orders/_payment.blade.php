{{-- Pesanan yang menunggu pembayaran (desain Figma P4 "Pembayaran VA"): nomor VA, cara bayar, ganti bank. --}}
@php
    $deadline = $payment?->expires_at ?? $order->expires_at;
@endphp

<div class="pay-page">
    <div class="site-container pay-page__inner">
        @if (session('status'))
            <div class="site-flash" role="status">{{ session('status') }}</div>
        @endif

        <section
            class="pay-card"
            aria-labelledby="pay-heading"
            @if ($payment)
                data-payment-watch
                data-status-url="{{ route('orders.status', $order->code) }}"
                data-current-status="{{ $order->status->value }}"
                data-expires-at="{{ $order->expires_at->toIso8601String() }}"
            @endif
        >
            <p class="badge badge--orange" data-order-status>{{ $order->status->label() }}</p>

            <h1 id="pay-heading" class="pay-card__title">Selesaikan pembayaran</h1>

            <p class="pay-card__deadline">
                <img src="{{ asset('images/brand/icon-clock.svg') }}" alt="" width="18" height="18">
                <span>Bayar sebelum <time datetime="{{ $deadline->toIso8601String() }}">{{ $deadline->translatedFormat('j M Y, H.i') }}</time> WIB</span>
            </p>

            @if ($payment)
                <div class="pay-card__va">
                    <p class="pay-card__va-label">Nomor virtual account {{ $payment->bank->label() }}</p>
                    <div class="pay-card__va-row">
                        <p class="pay-card__va-number" data-va-number>{{ implode(' ', str_split($payment->va_number, 4)) }}</p>
                        <button type="button" class="btn btn--secondary btn--sm" data-copy="{{ $payment->va_number }}" data-copied-label="Tersalin">Salin nomor</button>
                    </div>
                </div>
            @endif

            <dl class="pay-card__facts">
                <div class="pay-card__fact">
                    <dt>Kode pesanan</dt>
                    <dd>{{ $order->code }}</dd>
                </div>
                <div class="pay-card__fact pay-card__fact--total">
                    <dt>Total bayar</dt>
                    <dd><x-rupiah :value="$order->total" /></dd>
                </div>
            </dl>

            @if ($payment)
                <hr class="pay-card__rule">

                <h2 class="pay-card__subtitle">Cara bayar</h2>
                <ol class="pay-steps">
                    <li>Buka {{ $payment->bank->channels() }}.</li>
                    <li>Pilih transfer ke {{ $payment->bank->label() }} Virtual Account.</li>
                    <li>Masukkan nomor di atas, lalu konfirmasi.</li>
                </ol>

                @error('bank')
                    <p class="field__error" role="alert">{{ $message }}</p>
                @enderror

                <div class="pay-card__actions">
                    <a href="{{ route('orders.show', $order->code) }}" class="btn btn--primary">Cek status pembayaran</a>
                    <form method="POST" action="{{ route('orders.change-bank', $order->code) }}">
                        @csrf
                        <button type="submit" class="btn btn--ghost">Ganti bank</button>
                    </form>
                </div>

                <p class="pay-card__note" role="status" data-payment-watch-status>Status berubah otomatis setelah pembayaran diterima.</p>
            @else
                <hr class="pay-card__rule">

                <form method="POST" action="{{ route('orders.pay', $order->code) }}" class="pay-card__form">
                    @csrf
                    <x-bank-picker :banks="$banks" title="Pilih bank" />
                    <button type="submit" class="btn btn--primary btn--block">Buat Virtual Account</button>
                </form>
            @endif

            <details class="pay-card__details">
                <summary>Rincian pesanan</summary>
                <ul class="pay-card__items">
                    @foreach ($order->items as $item)
                        <li>
                            <span>{{ $item->product->name }}<br><span class="muted">{{ Illuminate\Support\Number::format($item->qty_kg, locale: 'id') }} kg × <x-rupiah :value="$item->price_per_kg" /></span></span>
                            <span><x-rupiah :value="$item->subtotal" /></span>
                        </li>
                    @endforeach
                    @if ($order->delivery_fee > 0)
                        <li><span>Ongkir Lalamove</span><span><x-rupiah :value="$order->delivery_fee" /></span></li>
                    @endif
                </ul>
            </details>

            <p class="pay-card__note">Simpan kode pesanan ini. Untuk membuka halaman ini lagi, pakai menu Cek pesanan dengan kode ini dan nomor WhatsApp atau email kamu.</p>
        </section>
    </div>
</div>
