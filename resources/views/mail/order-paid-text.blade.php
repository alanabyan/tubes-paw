Pembayaranmu sudah kami terima

Halo {!! $order->customer_name !!}, pesananmu sudah lunas dan sedang kami siapkan.

Kode pesanan: {!! $order->code !!}

Yang dipesan:
@foreach ($order->items as $item)
- {!! $item->product->name !!}, {!! Illuminate\Support\Number::format($item->qty_kg, locale: 'id') !!} kg
@endforeach
Total: {!! Illuminate\Support\Number::currency($order->total, in: 'IDR', locale: 'id', precision: 0) !!}

@if ($order->delivery_type === App\Enums\DeliveryType::Pickup)
Kami kirim email lagi begitu barangnya siap diambil di gudang. Bukti bayar bisa diunduh di halaman pesanan.
@else
Kurir Lalamove kami pesankan setelah biji kopi selesai dikemas. Link lacak dan bukti bayar ada di halaman pesanan.
@endif

Lihat pesanan: {!! $orderUrl !!}
