<x-layouts.panel :title="'Ubah: '.$supplier->name">
    <a href="{{ route('admin.suppliers.index') }}" class="text-sm text-kopi-700 hover:underline">&larr; Kembali ke daftar supplier</a>

    <form method="POST" action="{{ route('admin.suppliers.update', $supplier) }}" class="flex max-w-2xl flex-col gap-6 rounded-2xl bg-white p-6 ring-1 ring-kopi-100" novalidate>
        @csrf
        @method('PUT')

        @include('admin.suppliers._form')

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Simpan perubahan</button>
            <a href="{{ route('admin.suppliers.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100">Batal</a>
        </div>
    </form>
</x-layouts.panel>
