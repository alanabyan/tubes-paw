Pesananmu siap diambil

Halo {!! $order->customer_name !!}, biji kopimu sudah disiapkan di gudang kami.

Kode pesanan: {!! $order->code !!}
@if ($warehouseAddress)
Alamat gudang: {!! $warehouseAddress !!}
@endif

Yang diambil:
@foreach ($order->items as $item)
- {!! $item->product->name !!}, {!! Illuminate\Support\Number::format((float) $item->qty_kg, maxPrecision: 2, locale: 'id') !!} kg
@endforeach

Sebutkan kode pesanan beserta nama atau nomor WhatsApp pemesan saat mengambil.

Lihat pesanan: {!! $orderUrl !!}
