<x-layouts.panel title="Pesanan">
    <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl bg-white p-4 ring-1 ring-kopi-100" role="search">
        <div class="flex min-w-56 flex-1 flex-col gap-1.5">
            <label for="q" class="text-sm font-medium text-stone-700">Cari</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Kode, nama, atau no. HP"
                class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-kopi-500 focus:ring-2 focus:ring-kopi-200">
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="status" class="text-sm font-medium text-stone-700">Status</label>
            <select id="status" name="status" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-kopi-500 focus:ring-2 focus:ring-kopi-200">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($filters['status'] === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="tipe" class="text-sm font-medium text-stone-700">Cara pengambilan</label>
            <select id="tipe" name="tipe" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-kopi-500 focus:ring-2 focus:ring-kopi-200">
                <option value="">Semua</option>
                @foreach ($deliveryTypes as $type)
                    <option value="{{ $type->value }}" @selected($filters['tipe'] === $type)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Terapkan</button>
            @if ($filters['q'] !== '' || $filters['status'] || $filters['tipe'])
                <a href="{{ route('admin.orders.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-stone-600 transition hover:bg-kopi-50">Reset</a>
            @endif
        </div>
    </form>

    <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100">
        @if ($orders->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-500">
                {{ $filters['q'] !== '' || $filters['status'] || $filters['tipe'] ? 'Tidak ada pesanan yang cocok dengan filter.' : 'Belum ada pesanan.' }}
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Pesanan</th>
                            <th scope="col" class="px-5 py-3 font-medium">Pemesan</th>
                            <th scope="col" class="px-5 py-3 font-medium">Pengambilan</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Berat</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Total</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-kopi-100">
                        @foreach ($orders as $order)
                            <tr class="align-top" data-order-row="{{ $order->code }}">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-medium text-kopi-900 hover:underline">{{ $order->code }}</a>
                                    <div class="text-xs text-stone-500">{{ $order->created_at->translatedFormat('j M Y, H:i') }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="text-stone-800">{{ $order->customer_name }}</div>
                                    <div class="text-xs text-stone-500">{{ $order->phone }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <div>{{ $order->delivery_type->label() }}</div>
                                    @if ($order->delivery)
                                        <div class="text-xs text-stone-500">Kurir: {{ $order->delivery->status->label() }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap"><x-kg :value="$order->total_kg ?? 0" /></td>
                                <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums"><x-rupiah :value="$order->total" /></td>
                                <td class="px-5 py-3"><x-order-status :order="$order" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{ $orders->links() }}
</x-layouts.panel>
