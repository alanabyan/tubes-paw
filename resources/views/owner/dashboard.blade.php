<x-layouts.panel title="Dashboard Owner">
    <p class="text-sm text-stone-600">Halo, {{ auth()->user()->name }}. Grafik penjualan akan tampil di sini setelah fitur pesanan selesai.</p>

    <x-stock-table :products="$products" />
</x-layouts.panel>
