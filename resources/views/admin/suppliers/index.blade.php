<x-layouts.panel title="Supplier">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-stone-600">Pemasok biji kopi yang bisa dipilih saat mengajukan restok.</p>
        <a href="{{ route('admin.suppliers.create') }}" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">
            + Tambah supplier
        </a>
    </div>

    @error('supplier')
        <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100" role="alert">{{ $message }}</p>
    @enderror

    <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100">
        @if ($suppliers->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada supplier.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-kopi-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Supplier</th>
                            <th scope="col" class="px-5 py-3 font-medium">No. telepon</th>
                            <th scope="col" class="px-5 py-3 font-medium">Alamat</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Restok</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-kopi-100">
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td class="px-5 py-3 font-medium text-stone-800">{{ $supplier->name }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">{{ $supplier->phone }}</td>
                                <td class="max-w-xs px-5 py-3 text-stone-600">{{ $supplier->address ?? '–' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums">{{ $supplier->restock_requests_count }}×</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.suppliers.edit', $supplier) }}" class="rounded-lg px-3 py-1.5 text-xs font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-100">
                                            Ubah
                                        </a>
                                        @if ($supplier->restock_requests_count === 0)
                                            <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" data-confirm="Hapus supplier {{ $supplier->name }}?" onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-medium text-red-600 ring-1 ring-red-200 transition hover:bg-red-50">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{ $suppliers->links() }}
</x-layouts.panel>
