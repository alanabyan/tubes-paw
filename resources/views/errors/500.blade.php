<x-error-page code="500" title="Ada masalah di website kami">
    Coba lagi beberapa saat lagi. Kalau tadi sedang membuat pesanan, cek dulu pesanannya sebelum memesan ulang.

    <x-slot:actions>
        <a href="{{ route('home') }}" class="btn btn--primary">Ke beranda</a>
        <a href="{{ route('orders.track') }}" class="btn btn--secondary">Cek pesanan</a>
    </x-slot:actions>
</x-error-page>
