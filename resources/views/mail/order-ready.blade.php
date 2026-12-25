<x-mail.order :order="$order" title="Pesananmu siap diambil" :order-url="$orderUrl" button-label="Lihat pesanan" items-label="Yang diambil">
    <p style="margin: 0 0 24px;">Halo {{ $order->customer_name }}, biji kopimu sudah disiapkan di gudang kami.</p>

    <x-slot:details>
        @if ($warehouseAddress)
            <p style="margin: 0; font-size: 14px; color: #5f5a5b;">Alamat gudang</p>
            <p style="margin: 0 0 24px;">{{ $warehouseAddress }}</p>
        @endif
    </x-slot:details>

    <x-slot:next>
        <p style="margin: 0 0 24px;">Sebutkan kode pesanan beserta nama atau nomor WhatsApp pemesan saat mengambil.</p>
    </x-slot:next>
</x-mail.order>
