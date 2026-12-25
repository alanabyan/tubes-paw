{{-- Nama pemesan sengaja tidak ditulis: alamat email belum terverifikasi, jadi isian bebas tidak boleh ikut terkirim ke orang lain. --}}
<x-mail.order :order="$order" title="Pesananmu menunggu pembayaran" :order-url="$orderUrl" button-label="Bayar pesanan" show-total>
    <p style="margin: 0 0 24px;">Terima kasih sudah memesan. Stoknya kami sisihkan sampai batas waktu bayar di bawah.</p>

    <x-slot:details>
        <p style="margin: 0; font-size: 14px; color: #5f5a5b;">Bayar sebelum</p>
        <p style="margin: 0 0 24px;">{{ $order->expires_at->translatedFormat('l, j F Y, H.i') }} WIB</p>
    </x-slot:details>

    <x-slot:next>
        <p style="margin: 0 0 24px;">Nomor Virtual Account ada di halaman pesanan. Buka dengan kode pesanan dan nomor WhatsApp atau email yang kamu isi saat memesan.</p>
    </x-slot:next>
</x-mail.order>
