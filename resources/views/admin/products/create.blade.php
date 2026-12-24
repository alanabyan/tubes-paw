<x-layouts.panel title="Tambah produk">
    <x-slot:back><a href="{{ route('admin.products.index') }}">Semua produk</a></x-slot:back>

    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="panel-form" novalidate>
        @csrf

        @include('admin.products._form')

        <p class="order-note">Produk baru dimulai dengan stok 0 kg. Tambah stoknya lewat pengajuan restok supaya setiap perubahan tercatat.</p>

        <div class="panel-form__buttons">
            <button type="submit" class="btn btn--primary">Simpan produk</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn--ghost">Batal</a>
        </div>
    </form>
</x-layouts.panel>
