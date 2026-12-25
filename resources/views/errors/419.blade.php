<x-error-page code="419" title="Halaman sudah kedaluwarsa">
    Halaman tadi terbuka terlalu lama, jadi isiannya belum terkirim. Buka lagi halamannya, lalu kirim ulang.

    <x-slot:actions>
        <a href="{{ url()->previous(route('home')) }}" class="btn btn--primary">Buka lagi halamannya</a>
    </x-slot:actions>
</x-error-page>
