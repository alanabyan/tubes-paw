@props(['product', 'scale'])

{{-- Takaran stok: panjang batang = kelipatan batas minimum, garis tegak = batas minimum. Skala dari Product::stockGaugeScale(). --}}
@php
    $ratio = $product->stockRatio();
    // Tanpa batas minimum tidak ada pembanding: penuh bila ada stok, kosong bila habis.
    $fill = $ratio === null ? (int) ($product->stock_kg > 0) : min(1, $ratio / $scale);
@endphp
<span @class(['stock-gauge__bar', 'is-low' => $product->isLowStock()]) style="--fill: {{ round($fill, 4) }}; --min: {{ round(1 / $scale, 4) }}" aria-hidden="true">
    @if ($ratio !== null)
        <span class="stock-gauge__min"></span>
    @endif
</span>
