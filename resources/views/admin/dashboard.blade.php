<x-layouts.panel title="Dashboard Admin">
    <p class="text-sm text-stone-600">Halo, {{ auth()->user()->name }}. Berikut ringkasan stok saat ini.</p>

    <x-stock-table :products="$products" />
</x-layouts.panel>
