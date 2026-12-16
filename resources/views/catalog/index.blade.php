<x-layouts.public title="Biji kopi" bleed>
    <section id="katalog" class="site-section" aria-labelledby="katalog-heading">
        <div class="site-container">
            <div class="section-head">
                <h1 id="katalog-heading" class="t-section">
                    {{ $selectedType ? 'Kopi '.$selectedType->label() : 'Semua biji kopi' }} <span class="section-head__count">({{ $products->count() }})</span>
                </h1>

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
                        <span></span>
                    </div>

                    <ol class="price-list" data-row-preview>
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
