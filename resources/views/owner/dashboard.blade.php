<x-layouts.panel title="Dashboard Owner">
    <p class="text-sm text-stone-600">Halo, {{ auth()->user()->name }}. Grafik penjualan akan tampil di sini setelah fitur pesanan selesai.</p>

    @if ($pendingRestockCount > 0)
        <a href="{{ route('owner.restocks.index') }}" class="flex items-center justify-between gap-3 rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200 transition hover:bg-amber-100">
            <span class="font-semibold text-amber-900">{{ $pendingRestockCount }} pengajuan restok menunggu persetujuan Anda</span>
            <span class="text-sm font-medium text-amber-800">Tinjau &rarr;</span>
        </a>
    @endif

    <x-stock-table :products="$products" />
</x-layouts.panel>
