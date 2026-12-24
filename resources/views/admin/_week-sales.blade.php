{{-- Penjualan 7 hari terakhir: angka utama, batang per hari, tabel yang sama, dan ekspor CSV. --}}
@php
    $totals = $sales['totals'];
    $lastIndex = count($sales['buckets']) - 1;
    $compactRupiah = fn (int $value): string => match (true) {
        $value >= 1_000_000 => Illuminate\Support\Number::format($value / 1_000_000, maxPrecision: 1, locale: 'id').' jt',
        $value >= 1_000 => Illuminate\Support\Number::format($value / 1_000, maxPrecision: 0, locale: 'id').' rb',
        default => (string) $value,
    };
@endphp

<section class="week-sales" aria-labelledby="sales-heading" data-sales-report>
    <div class="week-sales__summary">
        <h2 id="sales-heading">Penjualan 7 hari terakhir</h2>
        <p class="week-sales__total figure"><x-rupiah :value="$totals['revenue']" /></p>
        <p class="week-sales__detail">{{ $formatKg($totals['kg']) }} dari {{ Illuminate\Support\Number::format($totals['orders'], locale: 'id') }} pesanan lunas, belum termasuk ongkir</p>
        <a href="{{ route('admin.sales.export') }}" class="btn btn--secondary btn--sm" download>Ekspor ke Excel</a>
    </div>

    @if ($totals['orders'] === 0)
        <p class="week-sales__empty">Belum ada pesanan lunas dalam 7 hari terakhir. Grafik terisi setelah pembayaran pertama masuk.</p>
    @else
        <div class="week-sales__chart">
            <ol class="bar-chart" aria-label="Omzet per hari">
                @foreach ($sales['buckets'] as $index => $bucket)
                    @php
                        $day = Illuminate\Support\Carbon::parse($bucket['start']);
                    @endphp
                    <li @class(['bar-chart__day', 'is-today' => $index === $lastIndex]) style="--value: {{ round($bucket['revenue'] / $salesMax, 4) }}">
                        <span class="bar-chart__value figure" aria-hidden="true">{{ $compactRupiah($bucket['revenue']) }}</span>
                        <span class="bar-chart__bar"></span>
                        <span class="bar-chart__tip" aria-hidden="true">
                            <span>{{ $day->translatedFormat('l, j M Y') }}</span>
                            <strong>Rp&nbsp;{{ Illuminate\Support\Number::format($bucket['revenue'], locale: 'id') }}, {{ $bucket['orders'] }} pesanan</strong>
                        </span>
                        {{-- Tombol tak terlihat di atas batang: rinciannya bisa dibuka dengan keyboard dan sentuhan. --}}
                        <button type="button" class="bar-chart__hit" aria-label="{{ $day->translatedFormat('l, j M Y') }}: Rp {{ Illuminate\Support\Number::format($bucket['revenue'], locale: 'id') }}, {{ $bucket['orders'] }} pesanan"></button>
                        <span class="bar-chart__label" aria-hidden="true">
                            @if ($index === $lastIndex)
                                Hari ini
                            @else
                                {{ $day->translatedFormat('j') }}<span class="bar-chart__month"> {{ $day->translatedFormat('M') }}</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ol>

            <details class="week-sales__table">
                <summary>Lihat angka lengkap</summary>
                <div class="panel-table__scroll">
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
                </div>
            </details>
        </div>
    @endif
</section>
