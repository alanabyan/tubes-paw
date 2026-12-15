<x-layouts.panel title="Restok">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-stone-600">Ajukan restok ke owner, lalu catat jumlah yang datang setelah disetujui.</p>
        <a href="{{ route('admin.restocks.create') }}" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">
            + Ajukan restok
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100">
        @if ($restocks->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada pengajuan restok.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Produk</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Diajukan</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 py-3 font-medium">Riwayat</th>
                            <th scope="col" class="px-5 py-3 font-medium">Penerimaan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-kopi-100">
                        @foreach ($restocks as $restock)
                            @php
                                $rowErrors = $errors->getBag(App\Http\Requests\Admin\ReceiveRestockRequest::errorBagFor($restock->id));
                                $inputId = 'received-'.$restock->id;
                            @endphp
                            <tr class="align-top">
                                <td class="px-5 py-3">
                                    <div class="font-medium text-stone-800">{{ $restock->product->name }}</div>
                                    <div class="text-xs text-stone-500">{{ $restock->supplier->name }}</div>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap"><x-kg :value="$restock->requested_kg" /></td>
                                <td class="px-5 py-3"><x-restock-status :status="$restock->status" /></td>
                                <td class="px-5 py-3 text-xs text-stone-500">
                                    <div>Diajukan {{ $restock->requestedBy->name }}, {{ $restock->created_at->translatedFormat('j M Y') }}</div>
                                    @if ($restock->approvedBy)
                                        <div>{{ $restock->status === App\Enums\RestockStatus::Rejected ? 'Ditolak' : 'Disetujui' }} {{ $restock->approvedBy->name }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($restock->status === App\Enums\RestockStatus::Approved)
                                        <form method="POST" action="{{ route('admin.restocks.receive', $restock) }}" class="flex flex-col gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <label for="{{ $inputId }}" class="text-xs text-stone-500">Jumlah yang datang (kg)</label>
                                            <div class="flex gap-2">
                                                <input
                                                    id="{{ $inputId }}"
                                                    name="received_kg"
                                                    type="number"
                                                    min="0.01"
                                                    step="0.01"
                                                    inputmode="decimal"
                                                    required
                                                    value="{{ $rowErrors->any() ? old('received_kg') : (float) $restock->requested_kg }}"
                                                    @class([
                                                        'w-28 rounded-lg border bg-white px-3 py-1.5 text-sm outline-none focus:ring-2',
                                                        'border-stone-300 focus:border-kopi-500 focus:ring-kopi-200' => $rowErrors->isEmpty(),
                                                        'border-red-400 focus:border-red-500 focus:ring-red-100' => $rowErrors->any(),
                                                    ])
                                                    @if ($rowErrors->any()) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
                                                >
                                                <button type="submit" class="rounded-lg bg-kopi-800 px-3 py-1.5 text-xs font-medium whitespace-nowrap text-white transition hover:bg-kopi-900">Catat diterima</button>
                                            </div>
                                            @if ($rowErrors->any())
                                                <p id="{{ $inputId }}-error" class="text-xs text-red-600">{{ $rowErrors->first('received_kg') }}</p>
                                            @endif
                                        </form>
                                    @elseif ($restock->status === App\Enums\RestockStatus::Received)
                                        <span class="text-sm"><x-kg :value="$restock->received_kg" /> diterima</span>
                                        <div class="text-xs text-stone-500">{{ $restock->updated_at->translatedFormat('j M Y') }}</div>
                                    @elseif ($restock->status === App\Enums\RestockStatus::Pending)
                                        <span class="text-xs text-stone-500">Menunggu owner</span>
                                    @else
                                        <span class="text-xs text-stone-400">–</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{ $restocks->links() }}
</x-layouts.panel>
