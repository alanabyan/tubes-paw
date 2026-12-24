{{-- Persetujuan restok (desain Figma "Persetujuan restok"): keputusan yang menunggu di kartu atas dengan akibatnya pada stok, riwayat di bawah. --}}
<x-layouts.panel
    title="Persetujuan restok"
    :heading="$pending->isNotEmpty() ? $pending->count().' pengajuan menunggu keputusan' : null"
    :subtitle="$pending->isNotEmpty() ? 'Setelah disetujui, admin mencatat jumlah saat barang datang.' : 'Tidak ada pengajuan yang menunggu keputusan. Pengajuan baru dari admin akan muncul di sini.'"
>
    @error('restock')
        <p class="site-flash site-flash--error" role="alert">{{ $message }}</p>
    @enderror

    @if ($pending->isNotEmpty())
        <ul class="restock-decisions" aria-label="Menunggu keputusan">
            @foreach ($pending as $restock)
                @php
                    $product = $restock->product;
                    $requestedKg = (float) $restock->requested_kg;
                    $stockAfterKg = $product->stock_kg + $requestedKg;
                    $hasMinimum = $product->min_stock_kg > 0;
                    // Tanpa batas minimum, batangnya memakai stok setelah restok sebagai panjang penuh.
                    $fill = $hasMinimum ? min(1, $product->stockRatio() / $stockScale) : $product->stock_kg / $stockAfterKg;
                    $fillAfter = $hasMinimum ? min(1, $product->stockRatio($requestedKg) / $stockScale) : 1;
                @endphp
                <li data-restock-decision="{{ $restock->id }}">
                    <div class="restock-decisions__name">
                        <h2>{{ $product->name }}</h2>
                        <p><x-kg :value="$restock->requested_kg" /> dari {{ $restock->supplier->name }}</p>
                        <p class="restock-meta">Diajukan {{ $restock->requestedBy->name }}, {{ $restock->created_at->translatedFormat('j F Y, H.i') }} WIB</p>
                    </div>

                    <div class="restock-decisions__stock">
                        <p class="restock-decisions__change">
                            <span>Stok sekarang <x-kg :value="$product->stock_kg" /></span>
                            <strong>Menjadi <x-kg :value="$stockAfterKg" /></strong>
                        </p>
                        <span
                            @class(['stock-gauge__bar stock-gauge__bar--after', 'is-low' => $product->isLowStock()])
                            style="--fill: {{ round($fill, 4) }}; --after: {{ round($fillAfter, 4) }}; --min: {{ round(1 / $stockScale, 4) }}"
                            aria-hidden="true"
                        >
                            @if ($hasMinimum)
                                <span class="stock-gauge__min"></span>
                            @endif
                        </span>
                        <p class="restock-meta">
                            @if (! $hasMinimum)
                                Tanpa batas minimum
                            @elseif ($stockAfterKg <= $product->min_stock_kg)
                                Batas minimum <x-kg :value="$product->min_stock_kg" /> (tetap menipis setelah restok)
                            @else
                                Batas minimum <x-kg :value="$product->min_stock_kg" />{{ $product->isLowStock() ? ' (stok sedang menipis)' : '' }}
                            @endif
                        </p>
                    </div>

                    <div class="restock-decisions__actions">
                        <form method="POST" action="{{ route('owner.restocks.reject', $restock) }}" data-confirm="Tolak pengajuan restok {{ $product->name }}?" onsubmit="return confirm(this.dataset.confirm)">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn--secondary" aria-label="Tolak restok {{ $product->name }}">Tolak</button>
                        </form>
                        <form method="POST" action="{{ route('owner.restocks.approve', $restock) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn--primary" aria-label="Setujui restok {{ $product->name }}">Setujui</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <section class="restock-history" aria-labelledby="history-heading">
        <h2 id="history-heading">Riwayat</h2>

        @if ($history->isEmpty())
            <p class="order-section__empty">Belum ada pengajuan yang diputuskan.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th scope="col">Produk</th>
                        <th scope="col" class="is-num">Diajukan</th>
                        <th scope="col" class="is-num">Diterima</th>
                        <th scope="col">Status</th>
                        <th scope="col">Diputuskan oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $restock)
                        <tr data-history-row>
                            <td class="restock-history__name">
                                <strong>{{ $restock->product->name }}</strong>
                                <span>{{ $restock->supplier->name }}</span>
                            </td>
                            <td class="restock-history__requested is-num figure"><x-kg :value="$restock->requested_kg" /></td>
                            <td @class(['restock-history__received is-num figure', 'is-empty' => $restock->received_kg === null])>
                                @if ($restock->received_kg !== null)
                                    <x-kg :value="$restock->received_kg" />
                                @else
                                    –
                                @endif
                            </td>
                            <td class="restock-history__status"><x-restock-status :status="$restock->status" /></td>
                            <td class="restock-history__owner">{{ $restock->approvedBy?->name ?? '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <x-panel-pagination :paginator="$history" />
    </section>
</x-layouts.panel>
