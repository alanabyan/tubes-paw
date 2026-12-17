@props(['title' => null, 'bleed' => false, 'pageFlash' => false])

@php
    // Menu publik (Figma: "Biji kopi", "Cek pesanan", lalu tombol keranjang), ditambah "Beranda".
    $menu = [
        ['label' => 'Beranda', 'route' => 'home'],
        ['label' => 'Biji kopi', 'route' => 'catalog.index'],
        ['label' => 'Cek pesanan', 'route' => 'orders.track'],
    ];
    $cartCount = app(App\Services\Cart::class)->count();
    $warehouseAddress = config('services.warehouse.address');
@endphp

{{--
    Layout publik. $bleed = true untuk halaman yang mengatur lebar sendiri (beranda, katalog, detail produk);
    halaman lain (keranjang, checkout, pesanan) tetap berada di kolom 72rem seperti sebelumnya.
    $pageFlash = true bila halaman menampilkan pesan session('status') sendiri di tempat yang pas.
--}}
<x-layouts.base :title="$title" site class="flex flex-col">
    <a class="skip" href="#isi">Langsung ke isi</a>

    <header @class(['site-nav', 'site-nav--plain' => request()->routeIs('home')])>
        <div class="site-container site-nav__bar">
            <x-site.logo />

            <nav aria-label="Menu utama" class="site-nav__links">
                <div class="site-nav__pages">
                    @foreach ($menu as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            class="site-nav__link"
                            @if (request()->routeIs($item['route'])) aria-current="page" @endif
                        >{{ $item['label'] }}</a>
                    @endforeach
                </div>

                <a
                    href="{{ route('cart.index') }}"
                    class="btn btn--secondary btn--sm site-nav__cart"
                    @if (request()->routeIs('cart.index')) aria-current="page" @endif
                ><span>Keranjang (<span data-cart-count>{{ $cartCount }}</span>)<span class="visually-hidden"> produk</span></span></a>
            </nav>
        </div>
    </header>

    <main id="isi" @class(['site-main', 'site-main--boxed' => ! $bleed])>
        @if (session('status') && ! $pageFlash)
            <div @class(['site-container' => $bleed])>
                <div class="site-flash" role="status">{{ session('status') }}</div>
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="site-container">
            <div class="site-footer__top">
                <div class="site-footer__brand">
                    <x-site.logo on-dark large />
                    <p>Member of Jakarta Entrepreneur</p>
                </div>

                <div class="site-footer__cols">
                    <div class="site-footer__col">
                        <h2>Pesan</h2>
                        <ul>
                            <li><a href="{{ route('catalog.index') }}">Biji kopi</a></li>
                            <li><a href="{{ route('orders.track') }}">Cek pesanan</a></li>
                            <li><a href="{{ route('cart.index') }}">Keranjang</a></li>
                        </ul>
                    </div>

                    @if ($warehouseAddress)
                        <div class="site-footer__col">
                            <h2>Gudang</h2>
                            <address>{{ $warehouseAddress }}</address>
                        </div>
                    @endif

                    <div class="site-footer__col">
                        <h2>Staf</h2>
                        <ul>
                            <li><a href="{{ route('login') }}">Masuk staf</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="site-footer__base">
                <p>&copy; Fakoe Kopi. Foto produk adalah ilustrasi.</p>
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
