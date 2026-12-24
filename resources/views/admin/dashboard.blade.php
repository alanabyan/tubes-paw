@php
    $totals = $sales['totals'];
    $lastIndex = count($sales['buckets']) - 1;
    $rangeLabel = $sales['from']->translatedFormat('j').' sampai '.now()->translatedFormat('j M Y');
    $axisLabel = function (int $value): string {
        if ($value === 0) {
            return '0';
        }

        return $value >= 1_000_000
            ? Illuminate\Support\Number::format($value / 1_000_000, maxPrecision: 1, locale: 'id').' jt'
            : Illuminate\Support\Number::format($value / 1_000, maxPrecision: 1, locale: 'id').' rb';
    };
    $formatKg = fn ($value): string => Illuminate\Support\Number::format((float) $value, maxPrecision: 2, locale: 'id').' kg';
    $statusTone = [
        App\Enums\OrderStatus::Paid->value => 'badge--orange',
        App\Enums\OrderStatus::ReadyForPickup->value => 'badge--gold',
        App\Enums\OrderStatus::NeedsRefund->value => 'badge--rust',
    ];
@endphp

<x-layouts.panel title="Dashboard" :subtitle="now()->translatedFormat('l, j F Y').'. Pesanan yang perlu kamu urus ada di bawah.'">
    {{-- Antrean hari ini: empat tugas pesanan, selalu tampil agar posisinya tetap. --}}
    <section class="panel-card panel-card--flush" aria-labelledby="queue-heading" data-order-tasks>
        <div class="panel-card__head">
            <h2 id="queue-heading" class="panel-card__title">Antrean hari ini</h2>
            <a href="{{ route('admin.orders.index') }}" class="btn btn--secondary btn--sm">Semua pesanan</a>
        </div>

        <ul class="queue">
            @foreach ($orderTasks as $task)
                <li>
                    <a href="{{ route('admin.orders.index', $task['filters']) }}" @class(['queue__task', 'is-empty' => $task['count'] === 0])>
                        <span class="queue__count figure">{{ $task['count'] }}</span>
                        <span class="queue__label">{{ $task['label'] }}</span>
                        <span class="queue__note">{{ $task['count'] === 0 ? 'Tidak ada' : $task['note'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Penjualan 7 hari terakhir: batang per hari, tabel yang sama di bawahnya, dan ekspor CSV. --}}
    <section class="panel-card" aria-labelledby="sales-heading" data-sales-report>
        <div class="panel-card__head">
            <div class="panel-card__heading">
                <h2 id="sales-heading" class="panel-card__title">Penjualan 7 hari terakhir</h2>
                <p class="panel-card__note">Omzet barang dari pesanan lunas, menurut waktu bayar.</p>
            </div>
            <div class="panel-card__tools">
                <span class="panel-card__note">{{ $rangeLabel }}</span>
                <a href="{{ route('admin.sales.export') }}" class="btn btn--secondary btn--sm" download>Ekspor ke Excel (CSV)</a>
            </div>
        </div>

        <div class="sales">
            <dl class="sales__totals">
                <div>
                    <dt>Omzet</dt>
                    <dd class="figure"><x-rupiah :value="$totals['revenue']" /></dd>
                </div>
                <div>
                    <dt>Terjual</dt>
                    <dd class="figure"><x-kg :value="$totals['kg']" /></dd>
                </div>
                <div>
                    <dt>Pesanan lunas</dt>
                    <dd class="figure">{{ Illuminate\Support\Number::format($totals['orders'], locale: 'id') }}</dd>
                </div>
            </dl>

            @if ($totals['orders'] === 0)
                <p class="sales__empty">Belum ada pesanan lunas dalam 7 hari terakhir. Grafik terisi setelah pembayaran pertama masuk.</p>
            @else
                <div class="bar-chart" role="img" aria-label="Grafik batang omzet per hari selama 7 hari terakhir. Angka lengkap ada di tabel di bawahnya.">
                    <div class="bar-chart__axis" aria-hidden="true">
                        @foreach ([4, 3, 2, 1, 0] as $step)
                            <span style="--step: {{ $step }}">{{ $axisLabel(intdiv($salesScaleMax * $step, 4)) }}</span>
                        @endforeach
                    </div>
                    <ol class="bar-chart__bars">
                        @foreach ($sales['buckets'] as $index => $bucket)
                            @php
                                $day = Illuminate\Support\Carbon::parse($bucket['start']);
                            @endphp
                            <li class="bar-chart__day">
                                <span @class(['bar-chart__bar', 'is-today' => $index === $lastIndex]) style="--value: {{ round($bucket['revenue'] / $salesScaleMax, 4) }}" tabindex="0" aria-hidden="true">
                                    <span class="bar-chart__tip">
                                        <span>{{ $day->translatedFormat('j M Y') }}</span>
                                        <strong>Rp&nbsp;{{ Illuminate\Support\Number::format($bucket['revenue'], locale: 'id') }}, {{ $bucket['orders'] }} pesanan</strong>
                                    </span>
                                </span>
                                <span class="bar-chart__label" aria-hidden="true">{{ $day->translatedFormat('j') }}<span class="bar-chart__month"> {{ $day->translatedFormat('M') }}</span></span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>

        @if ($totals['orders'] > 0)
            <details class="panel-disclosure">
                <summary>Lihat sebagai tabel</summary>
                <table class="panel-table" data-sales-table>
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col" class="is-num">Pesanan</th>
                            <th scope="col" class="is-num">Terjual</th>
                            <th scope="col" class="is-num">Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales['buckets'] as $bucket)
                            <tr>
                                <td>{{ Illuminate\Support\Carbon::parse($bucket['start'])->translatedFormat('l, j M Y') }}</td>
                                <td class="is-num figure">{{ $bucket['orders'] }}</td>
                                <td class="is-num figure"><x-kg :value="$bucket['kg']" /></td>
                                <td class="is-num figure"><x-rupiah :value="$bucket['revenue']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @endif
    </section>

    <div class="panel-split">
        {{-- Pesanan yang menunggu tindakan admin, dari yang paling lama. --}}
        <section class="panel-card" aria-labelledby="action-heading">
            <div class="panel-card__head">
                <h2 id="action-heading" class="panel-card__title">Perlu tindakan</h2>
                <span class="panel-card__note">Dari pesanan paling lama</span>
            </div>

            @if ($actionOrders->isEmpty())
                <p class="panel-empty">Tidak ada pesanan yang menunggu. Pesanan lunas baru akan muncul di sini.</p>
            @else
                <div class="panel-table__scroll">
                    <table class="panel-table panel-table--wide" data-action-orders>
                        <thead>
                            <tr>
                                <th scope="col">Pesanan</th>
                                <th scope="col">Pengambilan</th>
                                <th scope="col" class="is-num">Total</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($actionOrders as $order)
                                @php
                                    $distanceKm = $order->delivery?->distanceFromWarehouseKm();
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.orders.show', $order) }}" class="panel-table__strong">{{ $order->code }}</a>
                                        <span class="panel-table__sub">{{ $order->customer_name }}, <x-kg :value="$order->items->sum('qty_kg')" /></span>
                                    </td>
                                    <td>
                                        {{ $order->delivery_type->label() }}
                                        @if ($distanceKm !== null)
                                            <span class="panel-table__sub">{{ Illuminate\Support\Number::format($distanceKm, maxPrecision: 1, locale: 'id') }} km dari gudang</span>
                                        @endif
                                    </td>
                                    <td class="is-num figure"><x-rupiah :value="$order->total" /></td>
                                    <td><span class="badge {{ $statusTone[$order->status->value] ?? '' }}">{{ $order->status->label() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Stok di bawah batas minimum yang belum ditangani. --}}
        <section class="panel-card" aria-labelledby="low-stock-heading" @if ($openAlerts->isNotEmpty()) data-low-stock-alerts @endif>
            <h2 id="low-stock-heading" class="panel-card__title">Stok menipis{{ $openAlerts->isNotEmpty() ? ' ('.$openAlerts->count().')' : '' }}</h2>

            @if ($openAlerts->isEmpty())
                <p class="panel-empty">Semua stok masih di atas batas minimum.</p>
            @else
                <p class="panel-card__note">Ajukan restok agar pesanan tidak tertahan.</p>
                <ul class="low-stock">
                    @foreach ($openAlerts as $alert)
                        <li class="low-stock__item">
                            <a href="{{ route('admin.products.edit', $alert->product) }}" class="low-stock__name">{{ $alert->product->name }}</a>
                            <span class="low-stock__meta">Stok {{ $formatKg($alert->product->stock_kg) }}, batas {{ $formatKg($alert->product->min_stock_kg) }}, sejak {{ $alert->created_at->translatedFormat('j M Y') }}</span>
                            <a href="{{ route('admin.restocks.create', ['product' => $alert->product_id]) }}" class="btn btn--primary btn--sm">Ajukan restok</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Stok semua produk. --}}
    <section class="panel-card" aria-labelledby="stock-heading">
        <div class="panel-card__head">
            <h2 id="stock-heading" class="panel-card__title">Stok gudang</h2>
            <a href="{{ route('admin.products.index') }}" class="btn btn--ghost btn--sm">Kelola produk</a>
        </div>

        @if ($products->isEmpty())
            <p class="panel-empty">Belum ada produk. Tambahkan produk dulu agar stok bisa dipantau.</p>
        @else
            <div class="panel-table__scroll">
                <table class="panel-table panel-table--wide" data-stock-table>
                    <thead>
                        <tr>
                            <th scope="col">Produk</th>
                            <th scope="col">Jenis</th>
                            <th scope="col" class="is-num">Stok</th>
                            <th scope="col" class="is-num">Minimum</th>
                            <th scope="col" class="is-num">Harga per kg</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td class="panel-table__strong">{{ $product->name }}</td>
                                <td>{{ $product->type->label() }}</td>
                                <td class="is-num figure"><x-kg :value="$product->stock_kg" /></td>
                                <td class="is-num figure"><x-kg :value="$product->min_stock_kg" /></td>
                                <td class="is-num figure"><x-rupiah :value="$product->price_per_kg" /></td>
                                <td>
                                    @if ($product->isLowStock())
                                        <span class="badge badge--rust">Menipis</span>
                                    @elseif (! $product->is_active)
                                        <span class="badge">Nonaktif</span>
                                    @else
                                        <span class="badge">Aman</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.panel>
