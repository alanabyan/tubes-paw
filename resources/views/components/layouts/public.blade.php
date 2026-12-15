@props(['title' => null, 'bleed' => false])

@php
    // Menu publik. Route yang belum dibuat tampil sebagai "segera".
    $menu = [
        ['label' => 'Katalog', 'route' => 'catalog.index'],
        ['label' => 'Keranjang', 'route' => 'cart.index'],
        ['label' => 'Cek pesanan', 'route' => 'orders.track'],
    ];
    $cartCount = app(App\Services\Cart::class)->count();
    $warehouseAddress = config('services.warehouse.address');
@endphp

{{--
    Layout publik. $bleed = true untuk halaman yang mengatur lebar sendiri (katalog, detail produk);
    halaman lain (keranjang, checkout, pesanan) tetap berada di kolom 72rem seperti sebelumnya.
--}}
<x-layouts.base :title="$title" site class="flex flex-col">
    <a class="skip" href="#isi">Langsung ke isi</a>

    <header class="site-nav">
        <div class="site-container">
            <div class="site-nav__pill">
                <a href="{{ route('catalog.index') }}" class="site-nav__brand">Fakoe Kopi</a>

                <nav aria-label="Menu utama" class="site-nav__links">
                    @foreach ($menu as $item)
                        @if (Route::has($item['route']))
                            <a
                                href="{{ route($item['route']) }}"
                                class="site-nav__link"
                                @if (request()->routeIs($item['route'])) aria-current="page" @endif
                            >{{ $item['label'] }}@if ($item['route'] === 'cart.index' && $cartCount > 0)
                                <span class="site-nav__count" aria-label="{{ $cartCount }} produk di keranjang" data-cart-count>{{ $cartCount }}</span>
                            @endif</a>
                        @else
                            <span class="site-nav__link" aria-disabled="true" title="Segera hadir">{{ $item['label'] }}</span>
                        @endif
                    @endforeach
                </nav>
            </div>
        </div>
    </header>

    <main id="isi" @class(['site-main', 'site-main--boxed' => ! $bleed])>
        @if (session('status'))
            <div @class(['site-container' => $bleed])>
                <div class="site-flash" role="status">{{ session('status') }}</div>
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="site-footer is-night">
        <div class="site-container">
            <div class="site-footer__lead">
                <div>
                    <h2 class="t-section">Gudang</h2>
                    @if ($warehouseAddress)
                        <address class="site-footer__address">{{ $warehouseAddress }}</address>
                    @endif
                </div>

                <div class="site-footer__actions">
                    @if (Route::has('orders.track'))
                        <a href="{{ route('orders.track') }}" class="btn btn--quiet">Cek pesanan</a>
                    @endif
                    <ul class="site-footer__links" aria-label="Tautan halaman">
                        @foreach ($menu as $item)
                            @if (Route::has($item['route']))
                                <li><a href="{{ route($item['route']) }}" class="text-link">{{ $item['label'] }}</a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="site-footer__base">
                <p><span class="site-footer__brand">Fakoe Kopi</span><br>Biji kopi Nusantara untuk pembelian partai (min. 50 kg per produk).</p>
                @hasstack('photo-credits')
                    <p class="site-footer__credits">Foto: @stack('photo-credits')</p>
                @endif
            </div>
        </div>
    </footer>

    <script>
        window.hallmarkSlots = (m) => { for (const [k, v] of Object.entries(m)) { const s = document.querySelector(`[data-slot="${k}"]`); if (!s) continue; const im = new Image(); im.src = typeof v === 'string' ? v : v.src; im.alt = (typeof v === 'object' && v.alt) || s.dataset.alt || ''; s.querySelectorAll(':scope > img').forEach((o) => o.remove()); s.prepend(im); } };
        document.querySelectorAll('[data-slot] img').forEach((i) => { if (i.complete && !i.naturalWidth) i.remove(); else i.addEventListener('error', () => i.remove(), { once: true }); });
    </script>
</x-layouts.base>
