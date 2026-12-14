@props(['title'])

@php
    $user = auth()->user();

    // Menu per peran. Route yang belum dibuat tampil sebagai "segera".
    $menu = $user->isAdmin()
        ? [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard'],
            ['label' => 'Produk', 'route' => 'admin.products.index'],
            ['label' => 'Pesanan', 'route' => 'admin.orders.index'],
            ['label' => 'Restok', 'route' => 'admin.restocks.index'],
            ['label' => 'Supplier', 'route' => 'admin.suppliers.index'],
            ['label' => 'Harga', 'route' => 'admin.prices.index'],
        ]
        : [
            ['label' => 'Dashboard', 'route' => 'owner.dashboard'],
            ['label' => 'Persetujuan Restok', 'route' => 'owner.restocks.index'],
        ];
@endphp

<x-layouts.base :title="$title">
    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="border-b border-kopi-100 bg-white md:w-60 md:shrink-0 md:border-r md:border-b-0">
            <div class="flex items-center justify-between gap-3 px-5 py-4">
                <a href="{{ $user->dashboardUrl() }}" class="text-lg font-semibold tracking-tight text-kopi-900">Fakoe Kopi</a>
                <span class="rounded-full bg-kopi-100 px-2 py-0.5 text-xs font-medium text-kopi-800">{{ $user->role->label() }}</span>
            </div>

            <nav aria-label="Menu utama" class="flex gap-1 overflow-x-auto px-3 pb-3 md:flex-col md:overflow-visible">
                @foreach ($menu as $item)
                    @if (Route::has($item['route']))
                        @php($isActive = request()->routeIs(Str::endsWith($item['route'], '.index') ? Str::beforeLast($item['route'], '.').'.*' : $item['route']))
                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'shrink-0 rounded-lg px-3 py-2 text-sm font-medium transition',
                                'bg-kopi-800 text-white' => $isActive,
                                'text-stone-600 hover:bg-kopi-50 hover:text-kopi-900' => ! $isActive,
                            ])
                            @if ($isActive) aria-current="page" @endif
                        >{{ $item['label'] }}</a>
                    @else
                        <span class="flex shrink-0 cursor-not-allowed items-center gap-2 rounded-lg px-3 py-2 text-sm text-stone-400" aria-disabled="true">
                            {{ $item['label'] }}
                            <span class="rounded bg-stone-100 px-1.5 py-0.5 text-[10px] uppercase tracking-wide">segera</span>
                        </span>
                    @endif
                @endforeach
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 border-b border-kopi-100 bg-white/70 px-5 py-4 md:px-8">
                <h1 class="text-lg font-semibold text-kopi-900">{{ $title }}</h1>

                <div class="flex items-center gap-3">
                    <x-notification-bell />
                    <span class="hidden text-sm text-stone-500 sm:inline">{{ $user->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-100">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex flex-col gap-6 p-5 md:p-8">
                @if (session('status'))
                    <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-100" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
