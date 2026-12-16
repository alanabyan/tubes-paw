@props(['product'])

{{-- Satu baris di daftar harga katalog. Butuh $product dengan scope withReservedKg(). --}}
@php($canOrder = $product->canBeOrdered())
@php($detailUrl = Route::has('catalog.show') ? route('catalog.show', $product) : null)

<li @class(['price-row', 'price-row--out' => ! $canOrder])
    @if ($product->thumbnailUrl()) data-preview="{{ $product->thumbnailUrl() }}" @endif
>
    <div class="price-row__name">
        <h3>
            @if ($detailUrl)
                <a href="{{ $detailUrl }}" class="price-row__link">{{ $product->name }}</a>
            @else
                {{ $product->name }}
            @endif
        </h3>
        <p class="price-row__origin">{{ $product->origin }}</p>
    </div>

    <dl class="price-row__facts">
        <div>
            <dt>Jenis</dt>
            <dd>{{ $product->type->label() }}</dd>
        </div>
        <div>
            <dt>Stok tersedia</dt>
            <dd>
                @if ($canOrder)
                    <x-kg :value="$product->availableStockKg()" />
                @else
                    <span class="price-row__out">Stok habis</span>
                @endif
            </dd>
        </div>
        <div>
            <dt>Minimal order</dt>
            <dd><x-kg :value="$product->min_order_kg" /></dd>
        </div>
    </dl>

    <p class="price-row__price">
        <x-rupiah :value="$product->price_per_kg" class="figure" /><span class="price-row__unit">/ kg</span>
    </p>
</li>
