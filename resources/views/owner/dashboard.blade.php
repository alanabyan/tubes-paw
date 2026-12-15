<x-layouts.panel title="Dashboard Owner">
    <p class="text-sm text-stone-600">Halo, {{ auth()->user()->name }}. Berikut ringkasan penjualan dan stok.</p>

    @if ($pendingRestockCount > 0)
        <a href="{{ route('owner.restocks.index') }}" class="flex items-center justify-between gap-3 rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200 transition hover:bg-amber-100">
            <span class="font-semibold text-amber-900">{{ $pendingRestockCount }} pengajuan restok menunggu persetujuan Anda</span>
            <span class="text-sm font-medium text-amber-800">Tinjau &rarr;</span>
        </a>
    @endif

    @php
        $period = $report['period'];
        $totals = $report['totals'];
        $hasSales = $totals['orders'] > 0;
        $rangeLabel = $report['from']->translatedFormat('j M Y').' – '.now()->translatedFormat('j M Y');
    @endphp

    <section class="flex flex-col gap-5" aria-labelledby="sales-heading" data-sales-report>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="sales-heading" class="text-lg font-semibold text-kopi-950">Penjualan</h2>
                <p class="text-sm text-stone-500">{{ $rangeLabel }} · pesanan lunas, menurut waktu bayar</p>
            </div>

            {{-- Satu baris filter untuk semua grafik di bawahnya. --}}
            <form method="GET" action="{{ route('owner.dashboard') }}" class="flex flex-wrap items-end gap-3">
                <div class="flex flex-col gap-1">
                    <label for="periode" class="text-xs font-medium text-stone-600">Periode</label>
                    <select id="periode" name="periode" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm outline-none focus:border-kopi-500 focus:ring-2 focus:ring-kopi-200">
                        @foreach ($periods as $option)
                            <option value="{{ $option->value }}" @selected($option === $period)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="produk" class="text-xs font-medium text-stone-600">Produk</label>
                    <select id="produk" name="produk" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm outline-none focus:border-kopi-500 focus:ring-2 focus:ring-kopi-200">
                        <option value="">Semua produk</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected($selectedProduct?->is($product))>{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-1.5 text-sm font-medium text-white transition hover:bg-kopi-900">Tampilkan</button>
            </form>
        </div>

        <dl class="grid gap-3 sm:grid-cols-3" data-sales-totals>
            <div class="rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                <dt class="text-sm text-stone-500">Omzet barang</dt>
                <dd class="mt-1 text-2xl font-semibold text-kopi-950"><x-rupiah :value="$totals['revenue']" class="[font-variant-numeric:normal]" /></dd>
            </div>
            <div class="rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                <dt class="text-sm text-stone-500">Biji kopi terjual</dt>
                <dd class="mt-1 text-2xl font-semibold text-kopi-950"><x-kg :value="$totals['kg']" class="[font-variant-numeric:normal]" /></dd>
            </div>
            <div class="rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                <dt class="text-sm text-stone-500">Pesanan lunas</dt>
                <dd class="mt-1 text-2xl font-semibold text-kopi-950">{{ Illuminate\Support\Number::format($totals['orders'], locale: 'id') }}</dd>
            </div>
        </dl>

        @if (! $hasSales)
            <p class="rounded-2xl bg-white px-5 py-10 text-center text-sm text-stone-500 ring-1 ring-kopi-100">
                Belum ada penjualan lunas pada periode ini{{ $selectedProduct ? ' untuk '.$selectedProduct->name : '' }}.
            </p>
        @else
            <div @class(['grid gap-5', 'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]' => ! $selectedProduct])>
                <figure class="flex flex-col gap-3 rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                    <figcaption>
                        <span class="font-semibold text-kopi-950">Omzet per {{ ['harian' => 'hari', 'mingguan' => 'minggu', 'bulanan' => 'bulan'][$period->value] }}</span>
                        @if ($selectedProduct)
                            <span class="text-sm text-stone-500">· {{ $selectedProduct->name }}</span>
                        @endif
                    </figcaption>
                    <div class="relative h-72">
                        <canvas data-sales-chart="revenue" role="img" aria-label="Grafik batang omzet per {{ $period->value }}. Angka lengkap ada di tabel di bawah."></canvas>
                    </div>
                </figure>

                @unless ($selectedProduct)
                    <figure class="flex flex-col gap-3 rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                        <figcaption class="font-semibold text-kopi-950">Terjual per produk (kg)</figcaption>
                        <div class="relative" style="height: {{ max(160, count($report['products']) * 44 + 40) }}px">
                            <canvas data-sales-chart="products" role="img" aria-label="Grafik batang kg terjual per produk. Angka lengkap ada di tabel di bawah."></canvas>
                        </div>
                    </figure>
                @endunless
            </div>

            <script type="application/json" data-sales-data>@json(['buckets' => $report['buckets'], 'products' => $report['products']])</script>

            <details class="rounded-2xl bg-white ring-1 ring-kopi-100">
                <summary class="cursor-pointer px-5 py-3 text-sm font-medium text-kopi-800">Lihat sebagai tabel</summary>
                <div class="grid gap-5 px-5 pb-5 lg:grid-cols-2">
                    <table class="w-full text-left text-sm" data-sales-table="buckets">
                        <thead class="text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th scope="col" class="py-2 font-medium">Periode</th>
                                <th scope="col" class="py-2 text-right font-medium">Pesanan</th>
                                <th scope="col" class="py-2 text-right font-medium">Kg</th>
                                <th scope="col" class="py-2 text-right font-medium">Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-kopi-100 tabular-nums">
                            @foreach (array_reverse($report['buckets']) as $bucket)
                                <tr>
                                    <td class="py-1.5">{{ $bucket['label'] }}</td>
                                    <td class="py-1.5 text-right">{{ $bucket['orders'] }}</td>
                                    <td class="py-1.5 text-right"><x-kg :value="$bucket['kg']" /></td>
                                    <td class="py-1.5 text-right"><x-rupiah :value="$bucket['revenue']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <table class="w-full self-start text-left text-sm" data-sales-table="products">
                        <thead class="text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th scope="col" class="py-2 font-medium">Produk</th>
                                <th scope="col" class="py-2 text-right font-medium">Kg</th>
                                <th scope="col" class="py-2 text-right font-medium">Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-kopi-100 tabular-nums">
                            @foreach ($report['products'] as $row)
                                <tr>
                                    <td class="py-1.5">{{ $row['name'] }}</td>
                                    <td class="py-1.5 text-right"><x-kg :value="$row['kg']" /></td>
                                    <td class="py-1.5 text-right"><x-rupiah :value="$row['revenue']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </section>

    <x-stock-table :products="$products" />
</x-layouts.panel>
