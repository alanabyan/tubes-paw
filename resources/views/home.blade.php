<x-layouts.public title="Biji kopi pilihan" bleed>
    <section class="home-hero" aria-labelledby="hero-heading">
        <div class="site-container home-hero__grid">
            <div class="home-hero__text">
                <h1 id="hero-heading" class="t-display">Biji kopi pilihan, siap kamu seduh.</h1>
                <p class="lead">Biji kopi utuh dari gudang kami, minimal 50 kg per produk, tanpa perlu daftar akun.</p>
                <div class="home-hero__actions">
                    <a href="{{ route('catalog.index') }}" class="btn btn--primary">Lihat biji kopi</a>
                    <a href="{{ route('orders.track') }}" class="btn btn--secondary">Cek status pesanan</a>
                </div>
            </div>

            <figure class="photo home-hero__photo">
                <img src="{{ asset('images/produk/kecil/gayo-besar.webp') }}" width="1024" height="1024" alt="Kemasan biji kopi Fakoe di atas meja bersama cangkir kopi" fetchpriority="high">
            </figure>
        </div>
    </section>

    <section id="pilihan" class="home-picks" aria-labelledby="pilihan-heading">
        <div class="site-container">
            <div class="home-picks__head">
                <h2 id="pilihan-heading" class="t-section">Biji kopi pilihan</h2>
                <a href="{{ route('catalog.index') }}" class="btn btn--ghost">Lihat semua produk</a>
            </div>

            <nav aria-label="Filter jenis kopi" class="chips">
                <a href="{{ route('home') }}#pilihan" class="chip" @if (! $selectedType) aria-current="page" @endif>Semua</a>
                @foreach ($types as $type)
                    <a href="{{ route('home', ['jenis' => $type->value]) }}#pilihan" class="chip" @if ($selectedType === $type) aria-current="page" @endif>{{ $type->label() }}</a>
                @endforeach
            </nav>

            @if ($products->isEmpty())
                <p class="price-empty product-grid__empty">Belum ada produk {{ $selectedType?->label() }} yang tersedia.</p>
            @else
                <ul class="product-grid" role="list">
                    @foreach ($products as $product)
                        <li @class(['product-card', 'product-card--out' => ! $product->canBeOrdered()])>
                            @if ($product->thumbnailUrl())
                                <figure class="photo product-card__photo">
                                    <img src="{{ $product->thumbnailUrl() }}" width="640" height="640" alt="Kemasan biji kopi {{ $product->name }}" loading="lazy">
                                </figure>
                            @else
                                <figure class="photo photo--empty product-card__photo">
                                    <img src="{{ asset('images/brand/icon-coffee.svg') }}" width="24" height="24" alt="">
                                </figure>
                            @endif

                            <h3 class="product-card__name">
                                <a href="{{ route('catalog.show', $product) }}" class="product-card__link">{{ $product->name }}</a>
                            </h3>
                            <p class="product-card__meta">{{ $product->type->label() }}, {{ $product->origin }}</p>

                            <div class="product-card__buy">
                                <p class="product-card__price">
                                    <x-rupiah :value="$product->price_per_kg" /><span class="product-card__unit"> /kg</span>
                                </p>

                                @if ($product->canBeOrdered())
                                    <form method="POST" action="{{ route('cart.store') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <input type="hidden" name="qty_kg" value="{{ $product->min_order_kg }}">
                                        <button type="submit" class="btn btn--primary btn--sm">
                                            Tambah<span class="visually-hidden"> {{ Number::format($product->min_order_kg) }} kg {{ $product->name }}</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="product-card__out">Stok habis</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section class="home-pickup" aria-labelledby="ambil-heading">
        <div class="site-container">
            <div class="home-pickup__panel">
                <div class="home-pickup__head">
                    <h2 id="ambil-heading" class="t-section">Ambil sendiri atau kami antar</h2>
                    <a href="{{ route('catalog.index') }}" class="btn btn--primary">Pesan sekarang</a>
                </div>

                <ul class="home-pickup__options" role="list">
                    <li class="home-pickup__option">
                        <img src="{{ asset('images/brand/icon-store.svg') }}" width="28" height="28" alt="">
                        <h3 class="t-title">Ambil di gudang</h3>
                        <p>Datang setelah pembayaran lunas, tanpa ongkos kirim.</p>
                    </li>
                    <li class="home-pickup__option">
                        <img src="{{ asset('images/brand/icon-truck.svg') }}" width="28" height="28" alt="">
                        <h3 class="t-title">Diantar Lalamove</h3>
                        <p>Pilih titik di peta saat checkout, ongkirnya langsung terlihat.</p>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <section class="home-track" aria-labelledby="lacak-heading">
        <div class="site-container home-track__grid">
            <div class="home-track__head">
                <h2 id="lacak-heading" class="t-heading">Sudah pesan?</h2>
                <p class="muted">Masukkan kode pesanan dan no. HP atau email yang dipakai saat checkout.</p>
            </div>

            <form method="POST" action="{{ route('orders.track.store') }}" class="home-track__form">
                @csrf
                <div class="field">
                    <label for="lacak-kode" class="field__label">Kode pesanan</label>
                    <div class="field__control">
                        <input id="lacak-kode" name="code" class="field__input" placeholder="FK-261214-7KQ2M" autocomplete="off" autocapitalize="characters" maxlength="30" required>
                    </div>
                </div>
                <div class="field">
                    <label for="lacak-kontak" class="field__label">No. HP atau email</label>
                    <div class="field__control">
                        <input id="lacak-kontak" name="contact" class="field__input" autocomplete="email" maxlength="150" required>
                    </div>
                </div>
                <button type="submit" class="btn btn--dark">Cek status</button>
            </form>
        </div>
    </section>
</x-layouts.public>
