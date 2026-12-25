@props(['order', 'title', 'orderUrl', 'buttonLabel', 'itemsLabel' => 'Yang dipesan', 'showTotal' => false])

{{-- Kerangka email pesanan. Gaya ditulis inline karena banyak aplikasi email mengabaikan file CSS. --}}
@php
    $kg = fn (int $value): string => Illuminate\Support\Number::format($value, locale: 'id').' kg';
    $rupiah = fn (int $value): string => Illuminate\Support\Number::currency($value, in: 'IDR', locale: 'id', precision: 0);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #fbf2e8; color: #231f20; font-family: 'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif; font-size: 16px; line-height: 1.5;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #fbf2e8;">
    <tr>
        <td align="center" style="padding: 32px 16px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; text-align: left;">
                <tr>
                    <td style="padding: 0 0 20px; font-size: 22px; font-weight: bold;">fa<span style="color: #8a662a;">koe</span> kopi</td>
                </tr>
                <tr>
                    <td style="padding: 28px 24px; background-color: #ffffff; border: 1px solid #e4ded9; border-radius: 16px;">
                        <h1 style="margin: 0 0 16px; font-size: 24px; line-height: 1.3;">{{ $title }}</h1>
                        {{ $slot }}

                        <p style="margin: 0; font-size: 14px; color: #5f5a5b;">Kode pesanan</p>
                        <p style="margin: 0 0 24px; font-size: 22px; font-weight: bold;">{{ $order->code }}</p>

                        {{ $details ?? '' }}

                        <p style="margin: 0 0 4px; font-size: 14px; color: #5f5a5b;">{{ $itemsLabel }}</p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 0 0 24px; border-top: 1px solid #e4ded9;">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td style="padding: 10px 12px 10px 0; border-bottom: 1px solid #e4ded9;">{{ $item->product->name }}</td>
                                    <td align="right" valign="top" style="padding: 10px 0; border-bottom: 1px solid #e4ded9; white-space: nowrap;">{{ $kg($item->qty_kg) }}</td>
                                </tr>
                            @endforeach
                            @if ($showTotal)
                                @if ($order->delivery_fee > 0)
                                    <tr>
                                        <td style="padding: 10px 12px 10px 0; border-bottom: 1px solid #e4ded9;">Ongkir</td>
                                        <td align="right" style="padding: 10px 0; border-bottom: 1px solid #e4ded9; white-space: nowrap;">{{ $rupiah($order->delivery_fee) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding: 10px 12px 10px 0; font-weight: bold;">Total</td>
                                    <td align="right" style="padding: 10px 0; font-weight: bold; white-space: nowrap;">{{ $rupiah($order->total) }}</td>
                                </tr>
                            @endif
                        </table>

                        {{ $next }}

                        <a href="{{ $orderUrl }}" style="display: inline-block; padding: 14px 24px; background-color: #d97840; border-radius: 12px; color: #231f20; font-weight: bold; text-decoration: none;">{{ $buttonLabel }}</a>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 20px 0 0; font-size: 14px; color: #5f5a5b;">Email ini dikirim karena alamat ini dipakai untuk memesan di {{ config('app.name') }}.</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
