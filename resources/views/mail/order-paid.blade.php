<x-mail.order :order="$order" title="Pembayaranmu sudah kami terima" :order-url="$orderUrl" button-label="Lihat pesanan" show-total>
    <p style="margin: 0 0 24px;">Halo {{ $order->customer_name }}, pesananmu sudah lunas dan sedang kami siapkan.</p>

    <x-slot:next>
        @if ($order->delivery_type === App\Enums\DeliveryType::Pickup)
            <p style="margin: 0 0 24px;">Kami kirim email lagi begitu barangnya siap diambil di gudang. Bukti bayar bisa diunduh di halaman pesanan.</p>
        @else
            <p style="margin: 0 0 24px;">Kurir Lalamove kami pesankan setelah biji kopi selesai dikemas. Link lacak dan bukti bayar ada di halaman pesanan.</p>
        @endif
    </x-slot:next>
</x-mail.order>
