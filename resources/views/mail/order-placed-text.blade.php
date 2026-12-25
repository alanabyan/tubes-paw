Pesananmu menunggu pembayaran

Terima kasih sudah memesan. Stoknya kami sisihkan sampai batas waktu bayar di bawah.

Kode pesanan: {!! $order->code !!}
Bayar sebelum: {!! $order->expires_at->translatedFormat('l, j F Y, H.i') !!} WIB

Yang dipesan:
@foreach ($order->items as $item)
- {!! $item->product->name !!}, {!! Illuminate\Support\Number::format($item->qty_kg, locale: 'id') !!} kg
@endforeach
Total: {!! Illuminate\Support\Number::currency($order->total, in: 'IDR', locale: 'id', precision: 0) !!}

Nomor Virtual Account ada di halaman pesanan. Buka dengan kode pesanan dan nomor WhatsApp atau email yang kamu isi saat memesan.

Bayar pesanan: {!! $orderUrl !!}
