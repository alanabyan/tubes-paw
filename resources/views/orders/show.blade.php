<x-layouts.public :title="'Pesanan '.$order->code" bleed page-flash>
    {{-- Menunggu bayar: kartu VA (Figma P4). Sesudahnya: status dan timeline (Figma P5). --}}
    @if ($order->isAwaitingPayment())
        @include('orders._payment')
    @else
        @include('orders._status')
    @endif
</x-layouts.public>
