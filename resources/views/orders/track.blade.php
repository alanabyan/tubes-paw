{{-- Cek pesanan: kartu 640px di pita krem, sama dengan halaman pembayaran (Figma P4). --}}
@php($focusField = $errors->has('contact') || (! $errors->has('code') && $code !== '') ? 'contact' : 'code')

<x-layouts.public title="Cek pesanan" bleed page-flash>
    <div class="pay-page track-page">
        <div class="site-container pay-page__inner">
            @if (session('status'))
                <div class="site-flash" role="status">{{ session('status') }}</div>
            @endif

            <section class="pay-card" aria-labelledby="track-heading">
                <div class="track-page__head">
                    <h1 id="track-heading" class="pay-card__title">Cek pesanan</h1>
                    <p class="muted">Masukkan kode pesanan dan no. HP atau email yang dipakai saat checkout.</p>
                </div>

                <form method="POST" action="{{ route('orders.track.store') }}" class="track-page__form" novalidate>
                    @csrf
                    <x-site.field name="code" label="Kode pesanan" :value="$code" placeholder="FK-261214-7KQ2M" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="30" required :autofocus="$focusField === 'code'" />
                    <x-site.field name="contact" label="No. HP atau email" autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="150" required :autofocus="$focusField === 'contact'" />
                    <button type="submit" class="btn btn--primary btn--block">Lihat pesanan</button>
                </form>

                <hr class="pay-card__rule">

                <div class="track-page__help">
                    <h2>Di mana kode pesanannya?</h2>
                    <p class="muted">Kode berawalan FK ada di halaman pembayaran dan di bukti bayar (PDF) yang bisa diunduh setelah lunas.</p>
                </div>
            </section>
        </div>
    </div>
</x-layouts.public>
