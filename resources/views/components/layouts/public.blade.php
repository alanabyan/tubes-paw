@props(['title' => null])

@php
    // Menu publik. Route yang belum dibuat tampil sebagai "segera".
    $menu = [
        ['label' => 'Katalog', 'route' => 'catalog.index'],
        ['label' => 'Keranjang', 'route' => 'cart.index'],
        ['label' => 'Cek pesanan', 'route' => 'orders.track'],
    ];
    $cartCount = app(App\Services\Cart::class)->count();
@endphp

<x-layouts.base :title="$title" class="flex flex-col">
    <header class="sticky top-0 z-10 border-b border-kopi-100 bg-kopi-50/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3 sm:px-6">
            <a href="{{ route('catalog.index') }}" class="text-lg font-semibold tracking-tight text-kopi-900">Fakoe Kopi</a>

            <nav aria-label="Menu utama" class="flex items-center gap-1 text-sm">
                @foreach ($menu as $item)
                    @if (Route::has($item['route']))
                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'rounded-lg px-3 py-1.5 font-medium transition',
                                'bg-kopi-800 text-white' => request()->routeIs($item['route']),
                                'text-stone-600 hover:bg-kopi-100 hover:text-kopi-900' => ! request()->routeIs($item['route']),
                            ])
                            @if (request()->routeIs($item['route'])) aria-current="page" @endif
                        >{{ $item['label'] }}@if ($item['route'] === 'cart.index' && $cartCount > 0)
                            <span class="ml-1 rounded-full bg-kopi-600 px-1.5 py-0.5 text-xs text-white tabular-nums" aria-label="{{ $cartCount }} produk di keranjang" data-cart-count>{{ $cartCount }}</span>
                        @endif</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg px-3 py-1.5 text-stone-400" aria-disabled="true" title="Segera hadir">{{ $item['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-8 px-4 py-8 sm:px-6">
        @if (session('status'))
            <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-100" role="status">
                {{ session('status') }}
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-kopi-100 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-sm text-stone-500 sm:flex-row sm:justify-between sm:px-6">
            <p><span class="font-medium text-kopi-900">Fakoe Kopi</span> · Biji kopi Nusantara untuk pembelian partai (min. 50 kg per produk).</p>
            @if (config('services.warehouse.address'))
                <p class="sm:max-w-sm sm:text-right">Gudang: {{ config('services.warehouse.address') }}</p>
            @endif
        </div>
    </footer>
</x-layouts.base>
