<x-layouts.panel title="Persetujuan restok">
    @error('restock')
        <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100" role="alert">{{ $message }}</p>
    @enderror

    <section class="flex flex-col gap-3" aria-labelledby="pending-heading">
        <h2 id="pending-heading" class="font-semibold text-kopi-900">Menunggu keputusan ({{ $pending->count() }})</h2>

        @if ($pending->isEmpty())
            <p class="rounded-2xl bg-white px-5 py-8 text-center text-sm text-stone-500 ring-1 ring-kopi-100">Tidak ada pengajuan yang menunggu.</p>
        @else
            <ul class="grid gap-4 lg:grid-cols-2">
                @foreach ($pending as $restock)
                    <li class="flex flex-col gap-4 rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-kopi-950">{{ $restock->product->name }}</p>
                                <p class="text-sm text-stone-500">dari {{ $restock->supplier->name }}</p>
                            </div>
                            <p class="text-xl font-semibold text-kopi-900"><x-kg :value="$restock->requested_kg" /></p>
                        </div>

                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-xs text-stone-500">Stok sekarang</dt>
                                <dd @class(['font-medium', 'text-red-600' => $restock->product->isLowStock()])><x-kg :value="$restock->product->stock_kg" /></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-stone-500">Batas minimum</dt>
                                <dd class="font-medium"><x-kg :value="$restock->product->min_stock_kg" /></dd>
                            </div>
                            <div class="col-span-2">
                                <dt class="text-xs text-stone-500">Diajukan</dt>
                                <dd>{{ $restock->requestedBy->name }}, {{ $restock->created_at->translatedFormat('j F Y, H:i') }} WIB</dd>
                            </div>
                        </dl>

                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('owner.restocks.approve', $restock) }}" class="flex-1">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('owner.restocks.reject', $restock) }}" class="flex-1" data-confirm="Tolak pengajuan restok {{ $restock->product->name }}?" onsubmit="return confirm(this.dataset.confirm)">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full rounded-lg px-4 py-2 text-sm font-medium text-red-600 ring-1 ring-red-200 transition hover:bg-red-50">Tolak</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="history-heading">
        <h2 id="history-heading" class="font-semibold text-kopi-900">Riwayat</h2>

        <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100">
            @if ($history->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-stone-500">Belum ada riwayat.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">Produk</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Diajukan</th>
                                <th scope="col" class="px-5 py-3 text-right font-medium">Diterima</th>
                                <th scope="col" class="px-5 py-3 font-medium">Status</th>
                                <th scope="col" class="px-5 py-3 font-medium">Diputuskan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-kopi-100">
                            @foreach ($history as $restock)
                                <tr>
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-stone-800">{{ $restock->product->name }}</div>
                                        <div class="text-xs text-stone-500">{{ $restock->supplier->name }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap"><x-kg :value="$restock->requested_kg" /></td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        @if ($restock->received_kg !== null)
                                            <x-kg :value="$restock->received_kg" />
                                        @else
                                            –
                                        @endif
                                    </td>
                                    <td class="px-5 py-3"><x-restock-status :status="$restock->status" /></td>
                                    <td class="px-5 py-3 text-xs text-stone-500">{{ $restock->approvedBy?->name ?? '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{ $history->links() }}
    </section>
</x-layouts.panel>
