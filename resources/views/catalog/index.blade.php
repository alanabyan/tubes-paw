<x-layouts.public title="Katalog biji kopi" bleed>
    <section class="site-hero is-night" aria-labelledby="hero-heading">
        <x-site.photo name="hero" class="site-hero__photo" priority />

        <div class="site-container site-hero__content">
            <h1 id="hero-heading" class="t-display">Biji kopi Nusantara, langsung dari gudang</h1>
            <p class="lead">Minimal 50 kg per produk, tanpa perlu daftar akun.</p>
            <div class="site-hero__actions">
                <a href="#katalog" class="btn btn--primary">Lihat daftar harga</a>
            </div>
        </div>
    </section>

    <section id="katalog" class="site-section" aria-labelledby="katalog-heading">
        <div class="site-container">
            <div class="section-head">
                <h2 id="katalog-heading" class="t-section">
                    {{ $selectedType ? 'Kopi '.$selectedType->label() : 'Semua produk' }} <span class="section-head__count">({{ $products->count() }})</span>
                </h2>

                <nav aria-label="Filter jenis kopi" class="chips">
                    <a href="{{ route('catalog.index') }}#katalog" class="chip" @if (! $selectedType) aria-current="page" @endif>Semua</a>
                    @foreach ($types as $type)
                        <a href="{{ route('catalog.index', ['jenis' => $type->value]) }}#katalog" class="chip" @if ($selectedType === $type) aria-current="page" @endif>{{ $type->label() }}</a>
                    @endforeach
                </nav>
            </div>

            @if ($products->isEmpty())
                <p class="price-empty">
                    Belum ada produk {{ $selectedType ? $selectedType->label() : '' }} yang tersedia.
                </p>
            @else
                <div class="price-table">
                    <div class="price-table__head" aria-hidden="true">
                        <span>Produk dan asal</span>
                        <span>Jenis</span>
                        <span>Stok tersedia</span>
                        <span>Minimal order</span>
                        <span>Harga per kg</span>
                    </div>

                    <ol class="price-list">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
    </section>

    <x-site.order-steps photo />
</x-layouts.public>
