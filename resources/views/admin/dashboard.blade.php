@php
    $formatKg = fn ($value): string => Illuminate\Support\Number::format((float) $value, maxPrecision: 2, locale: 'id').' kg';
    $waitedText = function (Carbon\CarbonInterface $since, string $verb): string {
        $days = (int) $since->copy()->startOfDay()->diffInDays(today());

        return $verb.' '.match (true) {
            $days <= 0 => 'hari ini, '.$since->format('H.i'),
            $days === 1 => 'kemarin',
            default => $days.' hari lalu',
        };
    };
@endphp

<x-layouts.panel
    title="Dashboard"
    :heading="$orderCount > 0 ? $orderCount.' pesanan perlu dikerjakan' : 'Semua pesanan sudah dikerjakan'"
    :subtitle="now()->translatedFormat('l, j F Y')"
>
    <x-slot:actions>
        <a href="{{ route('admin.orders.index') }}" class="btn btn--secondary btn--sm">Semua pesanan</a>
    </x-slot:actions>

    {{-- Di layar sempit kolom stok ada di bawah daftar pesanan, jadi peringatannya diringkas di atas. --}}
    @if ($alertsToRestock->isNotEmpty())
        <a href="#stok-menipis" class="stock-notice">
            <span>
                @if ($alertsToRestock->count() === 1)
                    Stok {{ $alertsToRestock[0]->product->name }} tinggal {{ $formatKg($alertsToRestock[0]->product->stock_kg) }}
                @else
                    Stok {{ $alertsToRestock->count() }} produk menipis
                @endif
            </span>
            <span class="stock-notice__action">Lihat stok</span>
        </a>
    @endif

    <div class="desk">
        {{-- Pesanan yang menunggu admin, dikelompokkan menurut tindakannya, dari yang paling lama. --}}
        @if ($orderTasks !== [])
            <section class="desk__queue" aria-label="Pesanan yang perlu dikerjakan" data-action-orders>
                @foreach ($orderTasks as $task)
                    <div class="work-group">
                        <h2 class="work-group__title">{{ $task['label'] }} <span class="figure">{{ $task['count'] }}</span></h2>

                        <ul>
                            @foreach ($task['orders'] as $order)
                                @php
                                    $distanceKm = $order->delivery?->distanceFromWarehouseKm();
                                    $since = $waitingSince($order);
                                    $photos = $order->items->map(fn ($item) => $item->product?->thumbnailUrl())->filter()->unique()->take(2);
                                @endphp
                                <li class="work-item">
                                    <span class="work-item__photos" aria-hidden="true">
                                        @foreach ($photos as $photo)
                                            <img src="{{ $photo }}" width="48" height="48" alt="" loading="lazy">
                                        @endforeach
                                    </span>
                                    <div class="work-item__order">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="work-item__name">{{ $order->customer_name }}</a>
                                        <span class="work-item__goods">{{ $order->items->map(fn ($item): string => $item->product?->name.' '.$formatKg($item->qty_kg))->join(', ') ?: $order->code }}</span>
                                    </div>
                                    <div class="work-item__where">
                                        @if ($order->status === App\Enums\OrderStatus::Shipping)
                                            <span>Kurir {{ Str::lower($order->delivery->status->label()) }}</span>
                                        @elseif ($distanceKm !== null)
                                            <span>Diantar, {{ Illuminate\Support\Number::format($distanceKm, maxPrecision: 1, locale: 'id') }} km</span>
                                        @endif
                                        <time
                                            datetime="{{ $since->toIso8601String() }}"
                                            title="{{ $since->translatedFormat('l, j F Y, H.i') }} WIB"
                                            @class(['work-item__time', 'is-late' => $task['waitsForAdmin'] && $since->copy()->startOfDay()->diffInDays(today()) >= $longWaitDays])
                                        >{{ $waitedText($since, $order->paidPayment ? 'Lunas' : 'Dibuat') }}</time>
                                    </div>
                                    <a
                                        href="{{ route('admin.orders.show', $order) }}"
                                        @class(['btn', 'btn--sm', 'work-item__action', 'btn--primary' => $loop->first && $loop->parent->first, 'btn--secondary' => ! ($loop->first && $loop->parent->first)])
                                        aria-label="{{ $order->nextAdminAction() }}, pesanan {{ $order->customer_name }}"
                                    >{{ $order->nextAdminAction() }}</a>
                                </li>
                            @endforeach
                        </ul>

                        @if ($task['count'] > $task['orders']->count())
                            <a href="{{ route('admin.orders.index', $task['filters']) }}" class="work-group__more">Lihat semua {{ $task['count'] }} pesanan</a>
                        @endif
                    </div>
                @endforeach
            </section>
        @else
            {{-- Tanpa pesanan, penjualan naik ke tempat daftar tugas. --}}
            <div class="desk__clear">
                <p class="desk__empty" data-action-orders>Tidak ada pesanan yang menunggu. Pesanan yang baru lunas akan muncul di sini.</p>
                @include('admin._week-sales')
            </div>
        @endif

        <div class="desk__stock">
            {{-- Stok di bawah batas minimum yang belum ditangani. --}}
            @if ($openAlerts->isNotEmpty())
                <section class="low-stock" id="stok-menipis" aria-labelledby="low-stock-heading" data-low-stock-alerts>
                    <h2 id="low-stock-heading" class="low-stock__label">Stok menipis</h2>

                    @foreach ($openAlerts as $alert)
                        @php
                            $product = $alert->product;
                            $restock = $product->restockRequests->first();
                        @endphp
                        {{-- Yang paling mendesak tampil besar, sisanya baris ringkas. --}}
                        <article @class(['low-stock__item', 'low-stock__item--lead' => $loop->first])>
                            @if ($product->thumbnailUrl())
                                <img src="{{ $product->thumbnailUrl() }}" width="64" height="64" alt="">
                            @endif
                            <h3 class="low-stock__name">{{ $product->name }}</h3>
                            <p class="low-stock__amount">
                                <span class="figure">{{ $formatKg($product->stock_kg) }}</span>
                                <span>batas {{ $formatKg($product->min_stock_kg) }}</span>
                            </p>
                            @if ($restock?->status === App\Enums\RestockStatus::Pending)
                                <p class="low-stock__note">Restok {{ $formatKg($restock->requested_kg) }} sudah diajukan, menunggu persetujuan owner.</p>
                            @elseif ($restock)
                                <p class="low-stock__note">Restok {{ $formatKg($restock->requested_kg) }} sudah disetujui, menunggu barang datang.</p>
                            @else
                                <a
                                    href="{{ route('admin.restocks.create', ['product' => $product->id]) }}"
                                    class="btn btn--secondary btn--sm low-stock__action"
                                    aria-label="Ajukan restok {{ $product->name }}"
                                >{{ $loop->first ? 'Ajukan restok' : 'Restok' }}</a>
                            @endif
                        </article>
                    @endforeach
                </section>
            @endif

            {{-- Takaran stok: panjang batang = kelipatan stok minimum, jadi garis batasnya sejajar di semua produk. --}}
            <section class="stock-gauges" aria-labelledby="stock-heading">
                <div class="stock-gauges__head">
                    <h2 id="stock-heading">{{ $openAlerts->isNotEmpty() ? 'Stok lainnya' : 'Stok gudang' }}</h2>
                    @if ($otherProducts->isNotEmpty())
                        <span>Garis tegak: batas minimum</span>
                    @endif
                </div>

                @if ($otherProducts->isEmpty())
                    <p class="stock-gauges__empty">{{ $openAlerts->isEmpty() ? 'Belum ada produk aktif.' : 'Tidak ada produk aktif lainnya.' }}</p>
                @else
                    <ul>
                        @foreach ($otherProducts as $product)
                            @php
                                $ratio = $stockRatio($product);
                            @endphp
                            <li class="stock-gauge">
                                @if ($product->thumbnailUrl())
                                    <img src="{{ $product->thumbnailUrl() }}" width="36" height="36" alt="" loading="lazy">
                                @else
                                    <span class="stock-gauge__blank" aria-hidden="true"></span>
                                @endif
                                <div>
                                    <p class="stock-gauge__row">
                                        <a href="{{ route('admin.products.stock', $product) }}">{{ $product->name }}</a>
                                        <span class="figure">{{ $formatKg($product->stock_kg) }}<span class="visually-hidden">, batas minimum {{ $formatKg($product->min_stock_kg) }}</span></span>
                                    </p>
                                    <span class="stock-gauge__bar" style="--fill: {{ round(min(1, ($ratio ?? $stockScale) / $stockScale), 4) }}; --min: {{ round(1 / $stockScale, 4) }}" aria-hidden="true">
                                        @if ($ratio !== null)
                                            <span class="stock-gauge__min"></span>
                                        @endif
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>

    @if ($orderTasks !== [])
        @include('admin._week-sales')
    @endif
</x-layouts.panel>
