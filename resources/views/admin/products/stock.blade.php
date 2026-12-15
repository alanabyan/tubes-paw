<x-layouts.panel :title="'Stok: '.$product->name">
    <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
        <a href="{{ route('admin.products.index') }}" class="text-kopi-700 hover:underline">&larr; Kembali ke daftar produk</a>
        <a href="{{ route('admin.products.edit', $product) }}" class="text-kopi-700 hover:underline">Ubah data produk</a>
    </div>

    <dl class="grid gap-4 sm:grid-cols-3">
        <div @class(['rounded-2xl p-5 ring-1', 'bg-white ring-kopi-100' => ! $product->isLowStock(), 'bg-amber-50 ring-amber-200' => $product->isLowStock()])>
            <dt class="text-xs text-stone-500">Stok fisik di gudang</dt>
            <dd class="mt-1 text-2xl font-semibold text-kopi-950"><x-kg :value="$product->stock_kg" /></dd>
            <dd class="mt-1 text-xs text-stone-500">
                Batas menipis <x-kg :value="$product->min_stock_kg" />@if ($product->isLowStock()) · <span class="font-medium text-amber-800">menipis</span>@endif
            </dd>
        </div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
            <dt class="text-xs text-stone-500">Direservasi pesanan belum dibayar</dt>
            <dd class="mt-1 text-2xl font-semibold text-kopi-950"><x-kg :value="$reservedKg" /></dd>
            <dd class="mt-1 text-xs text-stone-500">Lepas otomatis bila pesanan kedaluwarsa.</dd>
        </div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-kopi-100">
            <dt class="text-xs text-stone-500">Tersedia untuk dijual</dt>
            <dd class="mt-1 text-2xl font-semibold text-kopi-950"><x-kg :value="$product->availableStockKg()" /></dd>
            <dd class="mt-1 text-xs text-stone-500">Angka yang tampil di katalog.</dd>
        </div>
    </dl>

    <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)] lg:items-start">
        <form method="POST" action="{{ route('admin.products.stock.adjust', $product) }}" class="flex flex-col gap-5 rounded-2xl bg-white p-5 ring-1 ring-kopi-100" novalidate>
            @csrf
            <h2 class="font-semibold text-kopi-900">Penyesuaian stok</h2>

            <fieldset class="flex flex-col gap-2">
                <legend class="mb-1.5 text-sm font-medium text-stone-700">Jenis</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ([App\Http\Requests\Admin\AdjustStockRequest::DIRECTION_IN => 'Tambah', App\Http\Requests\Admin\AdjustStockRequest::DIRECTION_OUT => 'Kurangi'] as $value => $label)
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg p-2.5 text-sm font-medium ring-1 ring-kopi-300 has-checked:bg-kopi-50 has-checked:ring-2 has-checked:ring-kopi-600">
                            <input type="radio" name="direction" value="{{ $value }}" required @checked(old('direction', App\Http\Requests\Admin\AdjustStockRequest::DIRECTION_OUT) === $value) class="accent-kopi-800">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('direction')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>

            <x-form.input name="qty_kg" label="Jumlah" type="number" suffix="kg" required min="0.01" step="0.01" inputmode="decimal" />

            <x-form.input name="note" label="Alasan" required maxlength="255" placeholder="Contoh: Hasil stock opname, 3 karung rusak"
                hint="Wajib diisi. Tercatat di riwayat mutasi." />

            <p class="rounded-lg bg-kopi-50 px-3 py-2 text-xs text-stone-600">
                Untuk barang dari supplier, gunakan menu <a href="{{ route('admin.restocks.index') }}" class="font-medium underline">Restok</a> supaya ada persetujuan owner.
                Mengurangi stok di bawah jumlah yang direservasi bisa membuat pesanan yang nanti dibayar perlu dikembalikan dananya.
            </p>

            <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Simpan penyesuaian</button>
        </form>

        <section class="flex flex-col gap-3" aria-labelledby="movements-heading">
            <h2 id="movements-heading" class="font-semibold text-kopi-900">Riwayat mutasi</h2>

            <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100">
                @if ($movements->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada mutasi stok.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-medium">Waktu</th>
                                    <th scope="col" class="px-5 py-3 font-medium">Jenis</th>
                                    <th scope="col" class="px-5 py-3 text-right font-medium">Jumlah</th>
                                    <th scope="col" class="px-5 py-3 font-medium">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-kopi-100" data-stock-movements>
                                @foreach ($movements as $movement)
                                    @php($isIncoming = (float) $movement->qty_kg > 0)
                                    <tr>
                                        <td class="px-5 py-3 whitespace-nowrap text-stone-600">{{ $movement->created_at->translatedFormat('j M Y, H:i') }}</td>
                                        <td class="px-5 py-3">{{ $movement->type->label() }}</td>
                                        <td @class(['px-5 py-3 text-right font-medium whitespace-nowrap tabular-nums', 'text-emerald-700' => $isIncoming, 'text-red-600' => ! $isIncoming])>
                                            {{ ($isIncoming ? '+' : '−').Illuminate\Support\Number::format(abs((float) $movement->qty_kg), maxPrecision: 2, locale: 'id') }} kg
                                        </td>
                                        <td class="px-5 py-3 text-stone-600">
                                            {{ $movement->note ?? '–' }}
                                            <div class="text-xs text-stone-400">{{ $movement->user?->name ?? 'Sistem' }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{ $movements->links() }}
        </section>
    </div>
</x-layouts.panel>
