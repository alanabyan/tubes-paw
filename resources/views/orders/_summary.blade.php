{{-- Kartu "Rincian pesanan" (Figma P5 dan P6). $showReceipt menampilkan tombol unduh bukti bayar. --}}
@php
    $isPickupOrder = $order->delivery_type === App\Enums\DeliveryType::Pickup;
    $isUnpaid = in_array($order->status, [App\Enums\OrderStatus::PendingPayment, App\Enums\OrderStatus::Expired, App\Enums\OrderStatus::Failed], true);
@endphp

<section class="status-card status-card--summary" aria-labelledby="summary-heading">
    <h2 id="summary-heading" class="status-card__subtitle">Rincian pesanan</h2>
    <ul class="status-lines">
        @foreach ($order->items as $item)
            <li>
                <span>{{ $item->product->name }} {{ Illuminate\Support\Number::format($item->qty_kg, locale: 'id') }} kg</span>
                <x-rupiah :value="$item->subtotal" />
            </li>
        @endforeach
        @unless ($isPickupOrder)
            <li><span>Ongkir</span><x-rupiah :value="$order->delivery_fee" /></li>
        @endunless
    </ul>
    <hr class="pay-card__rule">
    <div class="status-lines__total">
        <span>{{ $isUnpaid ? 'Total' : 'Total dibayar' }}</span>
        <x-rupiah :value="$order->total" />
    </div>
    @if (($showReceipt ?? false) && $order->hasPaymentReceipt())
        <a href="{{ route('orders.receipt', $order->code) }}" class="btn btn--secondary btn--sm" data-receipt-download>Unduh bukti bayar (PDF)</a>
    @endif
</section>
