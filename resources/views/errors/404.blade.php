<x-error-page code="404" title="Halaman tidak ditemukan">
    Alamatnya mungkin salah ketik, atau halamannya sudah tidak ada.

    <x-slot:actions>
        @auth
            <a href="{{ auth()->user()->dashboardUrl() }}" class="btn btn--primary">Kembali ke dashboard saya</a>
        @else
            <a href="{{ route('catalog.index') }}" class="btn btn--primary">Lihat biji kopi</a>
            <a href="{{ route('orders.track') }}" class="btn btn--secondary">Cek pesanan</a>
        @endauth
    </x-slot:actions>
</x-error-page>
