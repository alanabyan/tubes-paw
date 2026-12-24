@php
    $period = $report['period'];
    $totals = $report['totals'];
    $hasSales = $totals['orders'] > 0;
    $current = $report['buckets'][count($report['buckets']) - 1];
    $currentLabel = $period === App\Enums\SalesPeriod::Daily ? 'hari ini' : $period->unit().' ini';
    $topShare = $productSales->max('share') ?: 1;
    $rangeFrom = $report['from']->translatedFormat($report['from']->isSameYear(now()) ? 'j F' : 'j F Y');
    $filters = array_filter(['periode' => $period === App\Enums\SalesPeriod::Daily ? null : $period->value, 'produk' => $selectedProduct?->id]);
    $formatKg = fn ($value): string => Illuminate\Support\Number::format((float) $value, maxPrecision: 2, locale: 'id').' kg';
    $formatShare = fn (float $share): string => $share > 0 && $share < 0.01 ? '<1%' : round($share * 100).'%';
@endphp

{{-- Dashboard owner (desain Figma "Dashboard Pemilik"): omzet dan grafiknya, penjualan serta stok per produk, restok yang menunggu. --}}
<x-layouts.panel title="Dashboard" heading="Penjualan" :subtitle="$rangeFrom.' sampai '.now()->translatedFormat('j F Y')">
    <x-slot:actions>
        <form method="GET" action="{{ route('owner.dashboard') }}" class="sales-filter">
            <div class="field">
                <label for="periode" class="field__label">Periode</label>
                <div class="field__control">
                    <select id="periode" name="periode" class="field__input">
                        @foreach ($periods as $option)
                            <option value="{{ $option->value }}" @selected($option === $period)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="produk" class="field__label">Produk</label>
                <div class="field__control">
                    <select id="produk" name="produk" class="field__input">
                        <option value="">Semua produk</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected($selectedProduct?->is($product))>{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn--secondary">Tampilkan</button>
        </form>
    </x-slot:actions>

    <section class="sales-card" aria-labelledby="revenue-heading" data-sales-report>
        <div class="sales-card__head">
            <div>
                <h2 id="revenue-heading" class="sales-card__label">
                    Omzet {{ $selectedProduct?->name ?? 'barang' }}, belum termasuk ongkir
                    @if ($selectedProduct)
                        <a href="{{ route('owner.dashboard', Arr::except($filters, 'produk')) }}">Lihat semua produk</a>
                    @endif
                </h2>
                <p class="sales-card__total figure"><x-rupiah :value="$totals['revenue']" /></p>
            </div>
            <dl class="sales-card__facts" data-sales-totals>
                <div>
                    <dt class="sales-card__current">{{ $currentLabel }}</dt>
                    <dd class="figure"><x-rupiah :value="$current['revenue']" /></dd>
                </div>
                <div>
                    <dt>terjual</dt>
                    <dd class="figure">{{ $formatKg($totals['kg']) }}</dd>
                </div>
                <div>
                    <dt>pesanan lunas</dt>
                    <dd class="figure">{{ Illuminate\Support\Number::format($totals['orders'], locale: 'id') }}</dd>
                </div>
            </dl>
        </div>

        @if ($hasSales)
            <div class="sales-card__chart">
                <canvas data-sales-chart role="img" aria-label="Grafik batang omzet per {{ $period->unit() }}. Angka lengkap ada di tabel di bawah grafik."></canvas>
            </div>
            <script type="application/json" data-sales-data>@json(['buckets' => $report['buckets']])</script>

            <details class="sales-card__table">
                <summary>Lihat angka lengkap</summary>
                <div class="panel-table__scroll">
                    <table class="panel-table" data-sales-table>
                        <thead>
                            <tr>
                                <th scope="col">{{ Str::ucfirst($period->unit()) }}</th>
                                <th scope="col" class="is-num">Pesanan</th>
                                <th scope="col" class="is-num">Terjual</th>
                                <th scope="col" class="is-num">Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (array_reverse($report['buckets']) as $bucket)
                                <tr>
                                    <td>{{ $bucket['label'] }}</td>
                                    <td class="is-num figure">{{ $bucket['orders'] }}</td>
                                    <td class="is-num figure">{{ $formatKg($bucket['kg']) }}</td>
                                    <td class="is-num figure"><x-rupiah :value="$bucket['revenue']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @else
            <p class="sales-card__empty">Belum ada penjualan lunas pada periode ini{{ $selectedProduct ? ' untuk '.$selectedProduct->name : '' }}. Grafik terisi setelah pembayaran masuk.</p>
        @endif
    </section>

    <div @class(['owner-desk', 'has-approvals' => $pendingRestockCount > 0])>
        <section class="product-sales" aria-labelledby="products-heading">
            <div class="product-sales__head">
                <h2 id="products-heading">Penjualan dan stok per produk</h2>
                <a href="{{ route('owner.sales.export', $filters) }}" class="btn btn--secondary btn--sm" download>Ekspor ke Excel</a>
            </div>

            @if ($productSales->isEmpty())
                <p class="product-sales__empty">Belum ada produk.</p>
            @else
                <table class="product-sales__table" data-product-sales>
                    <thead>
                        <tr>
                            <th scope="col">Produk</th>
                            <th scope="col">Porsi omzet</th>
                            <th scope="col" class="is-num">Terjual</th>
                            <th scope="col" class="is-num">Omzet</th>
                            <th scope="col" class="is-num">Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($productSales as $row)
                            @php
                                $product = $row['product'];
                            @endphp
                            <tr @class(['is-selected' => $selectedProduct?->is($product)])>
                                <td class="product-sales__product">
                                    @if ($product->thumbnailUrl())
                                        <img src="{{ $product->thumbnailUrl() }}" width="40" height="40" alt="" loading="lazy">
                                    @else
                                        <span class="product-sales__blank" aria-hidden="true"></span>
                                    @endif
                                    <span>
                                        <a href="{{ route('owner.dashboard', [...$filters, 'produk' => $product->id]) }}" title="Lihat grafik {{ $product->name }}">{{ $product->name }}</a>
                                        <small>{{ $product->type->label() }}, <x-rupiah :value="$product->price_per_kg" /> per kg{{ $product->is_active ? '' : ', nonaktif' }}</small>
                                    </span>
                                </td>
                                <td class="product-sales__share">
                                    @if ($row['share'] > 0)
                                        <span class="product-sales__bar" style="--share: {{ round($row['share'] / $topShare, 4) }}" aria-hidden="true"></span>
                                    @endif
                                    <span class="figure">{{ $formatShare($row['share']) }}</span>
                                </td>
                                <td class="product-sales__kg is-num figure">{{ $formatKg($row['kg']) }}</td>
                                <td class="product-sales__revenue is-num figure"><x-rupiah :value="$row['revenue']" /></td>
                                <td @class(['product-sales__stock is-num figure', 'is-low' => $product->isLowStock()])>
                                    {{ $formatKg($product->stock_kg) }}<small>{{ $product->isLowStock() ? 'Menipis, batas' : 'batas' }} {{ $formatKg($product->min_stock_kg) }}</small>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        @if ($pendingRestockCount > 0)
            <section class="approval-card" aria-labelledby="approval-heading" data-pending-restocks>
                <h2 id="approval-heading">{{ $pendingRestockCount }} restok menunggu persetujuan Anda</h2>
                <ul>
                    @foreach ($pendingRestocks as $restock)
                        <li>
                            @if ($restock->product->thumbnailUrl())
                                <img src="{{ $restock->product->thumbnailUrl() }}" width="48" height="48" alt="">
                            @endif
                            <p class="approval-card__name"><span>{{ $restock->product->name }}</span> <span class="figure">{{ $formatKg($restock->requested_kg) }}</span></p>
                            <p class="approval-card__stock">Stok {{ $formatKg($restock->product->stock_kg) }}, {{ $restock->product->isLowStock() ? 'di bawah batas' : 'batas' }} {{ $formatKg($restock->product->min_stock_kg) }}</p>
                        </li>
                    @endforeach
                </ul>
                @if ($pendingRestockCount > $pendingRestocks->count())
                    <p class="approval-card__more">dan {{ $pendingRestockCount - $pendingRestocks->count() }} pengajuan lainnya</p>
                @endif
                <a href="{{ route('owner.restocks.index') }}" class="btn btn--primary btn--block">Tinjau pengajuan</a>
            </section>
        @endif
    </div>
</x-layouts.panel>
