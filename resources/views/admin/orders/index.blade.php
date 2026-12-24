@php
    $hasFilter = $filters['q'] !== '' || $filters['status'] || $filters['tipe'];
    $tabUrl = fn (App\Enums\OrderTab $target): string => route('admin.orders.index', array_filter([
        'tab' => $target === App\Enums\OrderTab::All ? null : $target->value,
        'tipe' => $filters['tipe']?->value,
        'q' => $filters['q'],
    ]));
@endphp

{{-- Daftar pesanan (desain Figma "Pesanan · Daftar"): tab menurut siapa yang ditunggu, tombol hanya di baris yang perlu dikerjakan. --}}
<x-layouts.panel title="Pesanan">
    <x-slot:actions>
        <form method="GET" action="{{ route('admin.orders.index') }}" class="order-search" role="search">
            @if ($tab !== App\Enums\OrderTab::All)
                <input type="hidden" name="tab" value="{{ $tab->value }}">
            @endif
            <x-site.field name="q" label="Cari" type="search" :value="$filters['q']" placeholder="Kode, nama, atau no. HP" />
            <div class="field">
                <label for="tipe" class="field__label">Cara pengambilan</label>
                <div class="field__control">
                    <select id="tipe" name="tipe" class="field__input">
                        <option value="">Semua</option>
                        @foreach (App\Enums\DeliveryType::cases() as $type)
                            <option value="{{ $type->value }}" @selected($filters['tipe'] === $type)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn--secondary">Terapkan</button>
        </form>
    </x-slot:actions>

    <div class="order-list">
        <nav class="tabs" aria-label="Kelompok pesanan" data-scroll-tabs>
            @foreach (App\Enums\OrderTab::cases() as $item)
                <a href="{{ $tabUrl($item) }}" class="tabs__link" @if ($item === $tab) aria-current="page" @endif>
                    {{ $item->label() }}
                    @if ($tabCounts[$item->value] ?? 0)
                        <span class="figure">{{ $tabCounts[$item->value] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        @if ($hasFilter)
            <p class="order-list__filter">
                {{ $orders->total() }} pesanan cocok{{ $filters['status'] ? ', status '.Str::lower($filters['status']->label()) : '' }}.
                <a href="{{ route('admin.orders.index', $tab === App\Enums\OrderTab::All ? [] : ['tab' => $tab->value]) }}">Hapus filter</a>
            </p>
        @endif

        @if ($orders->isEmpty())
            <p class="order-list__empty">{{ $hasFilter ? 'Tidak ada pesanan yang cocok. Coba kata lain atau hapus filter.' : $tab->emptyMessage() }}</p>
        @else
            <table class="order-table">
                <thead>
                    <tr>
                        <th scope="col"><span class="visually-hidden">Foto barang</span></th>
                        <th scope="col">Pemesan</th>
                        <th scope="col">Barang</th>
                        <th scope="col">Pengambilan</th>
                        <th scope="col" class="is-num">Total</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        @php
                            $photos = $order->items->map(fn ($item) => $item->product?->thumbnailUrl())->filter()->unique()->take(2);
                            $distanceKm = $order->delivery?->distanceFromWarehouseKm();
                            $action = $order->nextAdminAction();
                        @endphp
                        <tr data-order-row="{{ $order->code }}">
                            <td class="order-table__photos">
                                <span class="work-item__photos">
                                    @foreach ($photos as $photo)
                                        <img src="{{ $photo }}" width="48" height="48" alt="" loading="lazy">
                                    @endforeach
                                </span>
                            </td>
                            <td class="order-table__customer">
                                <a href="{{ route('admin.orders.show', $order) }}" class="work-item__name">{{ $order->customer_name }}</a>
                                <span class="order-table__meta">{{ $order->code }}, {{ $order->created_at->translatedFormat('j M, H.i') }}</span>
                            </td>
                            <td class="order-table__goods">
                                <x-kg :value="$order->items->sum('qty_kg')" />
                                <span class="order-table__meta">{{ $order->items->map(fn ($item) => $item->product?->name)->filter()->join(', ') }}</span>
                            </td>
                            <td class="order-table__delivery">
                                {{ $order->delivery_type === App\Enums\DeliveryType::Pickup ? 'Ambil di tempat' : 'Antar' }}
                                @if ($distanceKm !== null)
                                    <span class="order-table__meta">{{ Illuminate\Support\Number::format($distanceKm, maxPrecision: 1, locale: 'id') }} km</span>
                                @endif
                            </td>
                            <td class="order-table__total is-num"><x-rupiah :value="$order->total" /></td>
                            <td class="order-table__status"><x-order-status :order="$order" /></td>
                            <td class="order-table__action">
                                @if ($action)
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn btn--secondary btn--sm" aria-label="{{ $action }}, pesanan {{ $order->customer_name }}">{{ $action }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <x-panel-pagination :paginator="$orders" />
    </div>
</x-layouts.panel>
