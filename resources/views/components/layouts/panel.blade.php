{{-- Slot opsional: back (tautan kembali di atas judul), badge (di samping judul), actions (di kanan). --}}
@props(['title', 'heading' => null, 'subtitle' => null])

@inject('panelWorkCounts', 'App\Services\PanelWorkCounts')

@php
    $user = auth()->user();
    $workCounts = $panelWorkCounts->forUser($user);

    $menu = $user->isAdmin()
        ? [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'home'],
            ['label' => 'Pesanan', 'route' => 'admin.orders.index', 'icon' => 'clipboard'],
            ['label' => 'Produk', 'route' => 'admin.products.index', 'icon' => 'coffee'],
            ['label' => 'Harga', 'route' => 'admin.prices.index', 'icon' => 'tag'],
            ['label' => 'Restok', 'route' => 'admin.restocks.index', 'icon' => 'box'],
            ['label' => 'Supplier', 'route' => 'admin.suppliers.index', 'icon' => 'users'],
        ]
        : [
            ['label' => 'Dashboard', 'route' => 'owner.dashboard', 'icon' => 'home'],
            ['label' => 'Persetujuan restok', 'route' => 'owner.restocks.index', 'icon' => 'box'],
        ];
@endphp

{{-- Panel internal (desain Figma "Internal · Final"): menu samping krem dan halaman kerja putih. Di layar sempit menu pindah ke atas. --}}
<x-layouts.base :title="$title" site>
    <div class="panel">
        <header class="panel-side">
            <x-site.logo :href="$user->dashboardUrl()" label="Fakoe Kopi, ke dashboard" large />

            <nav class="panel-nav" aria-label="Menu utama" data-panel-nav>
                @foreach ($menu as $item)
                    @php
                        $isActive = request()->routeIs(Str::endsWith($item['route'], '.index') ? Str::beforeLast($item['route'], '.').'.*' : $item['route']);
                        $workCount = $workCounts[$item['route']] ?? 0;
                    @endphp
                    <a href="{{ route($item['route']) }}" @class(['panel-nav__link', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>
                        <x-panel-icon :name="$item['icon']" />
                        <span class="panel-nav__label">{{ $item['label'] }}</span>
                        @if ($workCount > 0)
                            <span class="panel-nav__count figure" data-work-count="{{ $item['route'] }}">{{ $workCount }}<span class="visually-hidden"> perlu dikerjakan</span></span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="panel-account">
                <div class="panel-account__user">
                    <span class="panel-account__name">{{ $user->name }}</span>
                    <span class="panel-account__role">{{ $user->role->label() }}</span>
                </div>
                <x-notification-bell />
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="panel-account__button" aria-label="Keluar" title="Keluar"><x-panel-icon name="logout" /></button>
                </form>
            </div>
        </header>

        <main class="panel-main">
            <div class="panel-head">
                <div class="panel-head__text">
                    @isset($back)
                        <p class="panel-head__back">{{ $back }}</p>
                    @endisset
                    <div class="panel-head__heading">
                        <h1 class="panel-head__title">{{ $heading ?? $title }}</h1>
                        {{ $badge ?? '' }}
                    </div>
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
    </div>
</x-layouts.base>
