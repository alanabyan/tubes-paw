<x-layouts.panel title="Dashboard Admin">
    <p class="text-sm text-stone-600">Halo, {{ auth()->user()->name }}. Berikut ringkasan pesanan dan stok saat ini.</p>

    @if ($orderTasks)
        <section class="flex flex-col gap-3 rounded-2xl bg-white p-5 ring-1 ring-kopi-100" aria-labelledby="order-tasks-heading" data-order-tasks>
            <h2 id="order-tasks-heading" class="font-semibold text-kopi-950">Pesanan perlu ditindaklanjuti</h2>
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($orderTasks as $task)
                    <li>
                        <a href="{{ route('admin.orders.index', $task['filters']) }}" class="flex flex-col gap-0.5 rounded-xl bg-kopi-50 p-4 transition hover:bg-kopi-100">
                            <span class="text-2xl font-semibold text-kopi-900 tabular-nums">{{ $task['count'] }}</span>
                            <span class="text-sm text-stone-600">{{ $task['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($openAlerts->isNotEmpty())
        <section class="flex flex-col gap-3 rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200" aria-labelledby="low-stock-heading" data-low-stock-alerts>
            <h2 id="low-stock-heading" class="font-semibold text-amber-900">Stok menipis ({{ $openAlerts->count() }})</h2>

            <ul class="flex flex-col divide-y divide-amber-200/70">
                @foreach ($openAlerts as $alert)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
                        <div>
                            <a href="{{ route('admin.products.edit', $alert->product) }}" class="font-medium text-amber-950 hover:underline">{{ $alert->product->name }}</a>
                            <p class="text-amber-800">
                                Stok <x-kg :value="$alert->product->stock_kg" class="font-semibold" />
                                · batas <x-kg :value="$alert->product->min_stock_kg" />
                                · sejak {{ $alert->created_at->translatedFormat('j M Y') }}
                            </p>
                        </div>

                        @if (Route::has('admin.restocks.create'))
                            <a href="{{ route('admin.restocks.create', ['product' => $alert->product_id]) }}" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-amber-700">Ajukan restok</a>
                        @else
                            <span class="rounded-lg bg-amber-100 px-3 py-1.5 text-xs text-amber-700" title="Segera hadir">Ajukan restok (segera)</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-stock-table :products="$products" />
</x-layouts.panel>
