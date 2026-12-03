<x-layouts.panel title="Tambah produk">
    <a href="{{ route('admin.products.index') }}" class="text-sm text-kopi-700 hover:underline">&larr; Kembali ke daftar produk</a>

    <form method="POST" action="{{ route('admin.products.store') }}" class="flex max-w-2xl flex-col gap-6 rounded-2xl bg-white p-6 ring-1 ring-kopi-100" novalidate>
        @csrf

        @include('admin.products._form')

        <p class="rounded-lg bg-kopi-50 px-3 py-2 text-xs text-stone-600">
            Produk baru dimulai dengan stok 0 kg. Stok ditambahkan lewat pengajuan restok supaya setiap perubahan stok tercatat.
        </p>

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">Simpan produk</button>
            <a href="{{ route('admin.products.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100">Batal</a>
        </div>
    </form>
</x-layouts.panel>
