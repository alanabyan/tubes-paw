@props(['title', 'heading' => null, 'subtitle' => null])

@php
    $user = auth()->user();

    // Menu per peran. Route yang belum dibuat tampil sebagai "segera".
    $menu = $user->isAdmin()
        ? [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard'],
            ['label' => 'Pesanan', 'route' => 'admin.orders.index'],
            ['label' => 'Produk', 'route' => 'admin.products.index'],
            ['label' => 'Harga', 'route' => 'admin.prices.index'],
            ['label' => 'Restok', 'route' => 'admin.restocks.index'],
            ['label' => 'Supplier', 'route' => 'admin.suppliers.index'],
        ]
        : [
            ['label' => 'Dashboard', 'route' => 'owner.dashboard'],
            ['label' => 'Persetujuan restok', 'route' => 'owner.restocks.index'],
        ];
@endphp

{{-- Panel internal (desain Figma "Internal · Hallmark"): bar atas berisi logo, menu peran, notifikasi dan akun. --}}
<x-layouts.base :title="$title" site>
    <header class="panel-bar">
        <div class="panel-bar__inner site-container">
            <x-site.logo :href="$user->dashboardUrl()" label="Fakoe Kopi, ke dashboard" />

            <nav class="panel-nav" aria-label="Menu utama">
                @foreach ($menu as $item)
                    @if (Route::has($item['route']))
                        @php
                            $isActive = request()->routeIs(Str::endsWith($item['route'], '.index') ? Str::beforeLast($item['route'], '.').'.*' : $item['route']);
                        @endphp
                        <a href="{{ route($item['route']) }}" @class(['panel-nav__link', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @else
                        <span class="panel-nav__link is-soon" aria-disabled="true">{{ $item['label'] }} (segera)</span>
                    @endif
                @endforeach
            </nav>

            <div class="panel-bar__account">
                <x-notification-bell />
                <div class="panel-bar__user">
                    <span class="panel-bar__name">{{ $user->name }}</span>
                    <span class="panel-bar__role">{{ $user->role->label() }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn--secondary btn--sm">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="panel-main site-container">
        <div class="panel-head">
            <div class="panel-head__text">
                <h1 class="panel-head__title">{{ $heading ?? $title }}</h1>
                @if ($subtitle)
                    <p class="panel-head__subtitle">{{ $subtitle }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="panel-head__actions">{{ $actions }}</div>
            @endisset
        </div>

        @if (session('status'))
            <div class="site-flash" role="status">{{ session('status') }}</div>
        @endif

        <div class="panel-body">
            {{ $slot }}
        </div>
    </main>
</x-layouts.base>
