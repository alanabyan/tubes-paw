@props(['product'])

{{-- Satu baris di daftar harga katalog, dengan tombol Tambah. Butuh $product dengan scope withReservedKg(). --}}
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

    <p class="price-row__price" data-preview-stop>
        <x-rupiah :value="$product->price_per_kg" class="figure" /><span class="price-row__unit">/ kg</span>
    </p>

    <div class="price-row__add">
        @if ($canOrder)
            {{-- Tambah memasukkan jumlah minimal, lalu pembeli dibawa ke halaman keranjang untuk mengatur jumlahnya. --}}
            <form method="POST" action="{{ route('cart.store') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="qty_kg" value="{{ $product->min_order_kg }}">
                <button type="submit" class="btn btn--primary btn--sm">
                    Tambah<span class="visually-hidden"> {{ Illuminate\Support\Number::format($product->min_order_kg, locale: 'id') }} kg {{ $product->name }}</span>
                </button>
            </form>
        @endif
    </div>
</li>
