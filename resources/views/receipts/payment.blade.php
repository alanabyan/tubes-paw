@php
    $rupiah = fn (int $value): string => Illuminate\Support\Number::currency($value, in: 'IDR', locale: 'id', precision: 0);
    $kg = fn ($value): string => Illuminate\Support\Number::format((float) $value, maxPrecision: 2, locale: 'id').' kg';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Bayar {{ $order->code }}</title>
    <style>
        @page { margin: 28px 30px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { color: #1c1917; font-size: 10px; line-height: 1.45; }
        .brand { font-size: 17px; font-weight: bold; color: #3f2a1d; }
        .muted { color: #78716c; }
        .title { margin-top: 14px; font-size: 13px; font-weight: bold; letter-spacing: 1px; }
        .stamp { display: inline-block; padding: 3px 10px; border: 1.5px solid #047857; border-radius: 4px; color: #047857; font-weight: bold; font-size: 11px; letter-spacing: 2px; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta td.label { width: 34%; color: #78716c; }
        .items { margin-top: 12px; }
        .items th { text-align: left; font-size: 9px; color: #78716c; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #d6d3d1; padding: 5px 0; }
        .items td { padding: 6px 0; border-bottom: 1px solid #f5f5f4; vertical-align: top; }
        .right, .items th.right { text-align: right; }
        .totals td { padding: 3px 0; }
        .grand td { padding-top: 7px; border-top: 1.5px solid #3f2a1d; font-size: 12px; font-weight: bold; }
        .section { margin-top: 14px; }
        .footer { margin-top: 18px; padding-top: 8px; border-top: 1px dashed #d6d3d1; font-size: 8.5px; color: #78716c; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td>
                <div class="brand">{{ config('app.name') }}</div>
                <div class="muted">Grosir biji kopi</div>
                @if (config('services.warehouse.address'))
                    <div class="muted">{{ config('services.warehouse.address') }}</div>
                @endif
            </td>
            <td class="right" style="vertical-align: top;"><span class="stamp">LUNAS</span></td>
        </tr>
    </table>

    <div class="title">BUKTI PEMBAYARAN</div>

    <table class="meta section">
        <tr><td class="label">Kode pesanan</td><td><strong>{{ $order->code }}</strong></td></tr>
        <tr><td class="label">Tanggal pesan</td><td>{{ $order->created_at->translatedFormat('j F Y, H:i') }} WIB</td></tr>
        <tr><td class="label">Tanggal bayar</td><td>{{ $payment->paid_at?->translatedFormat('j F Y, H:i') ?? '-' }} WIB</td></tr>
        <tr><td class="label">Metode bayar</td><td>Virtual Account {{ $payment->bank->label() }}{{ $payment->va_number ? ' · '.$payment->va_number : '' }}</td></tr>
        <tr><td class="label">ID transaksi</td><td>{{ $payment->midtrans_order_id }}</td></tr>
    </table>

    <table class="meta section">
        <tr><td class="label">Pemesan</td><td>{{ $order->customer_name }}</td></tr>
        <tr><td class="label">No. HP</td><td>{{ $order->phone }}</td></tr>
        <tr><td class="label">Email</td><td>{{ $order->email }}</td></tr>
        <tr><td class="label">Pengambilan</td><td>{{ $order->delivery_type->label() }}</td></tr>
        @if ($order->delivery)
            <tr><td class="label">Alamat antar</td><td>{{ $order->delivery->dropoff_address }}</td></tr>
        @endif
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Produk</th>
                <th class="right">Jumlah</th>
                <th class="right">Harga/kg</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product->name }}</td>
                    <td class="right">{{ $kg($item->qty_kg) }}</td>
                    <td class="right">{{ $rupiah($item->price_per_kg) }}</td>
                    <td class="right">{{ $rupiah($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals section">
        <tr><td class="muted">Subtotal</td><td class="right">{{ $rupiah($order->subtotal) }}</td></tr>
        <tr><td class="muted">Ongkir</td><td class="right">{{ $rupiah($order->delivery_fee) }}</td></tr>
        <tr class="grand"><td>Total dibayar</td><td class="right">{{ $rupiah($order->total) }}</td></tr>
    </table>

    <div class="footer">
        Bukti ini dibuat otomatis oleh sistem {{ config('app.name') }} pada {{ now()->translatedFormat('j F Y, H:i') }} WIB dan sah tanpa tanda tangan.
        Cek status pesanan kapan saja di {{ route('orders.track', ['kode' => $order->code]) }}.
    </div>
</body>
</html>
