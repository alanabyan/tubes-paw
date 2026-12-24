@props(['order'])

{{-- Badge status pesanan di panel admin. Order perlu sudah memuat relasi delivery. --}}
@php
    $status = $order->status;
    // Pesanan menunggu bayar yang sudah lewat batas waktu tampil sebagai kedaluwarsa
    // walau cron belum sempat mengubah statusnya.
    $shownStatus = $status === App\Enums\OrderStatus::PendingPayment && ! $order->isAwaitingPayment()
        ? App\Enums\OrderStatus::Expired
        : $status;
    $hasFailedCourier = $order->hasFailedCourier();
    $tone = match (true) {
        $hasFailedCourier, $shownStatus === App\Enums\OrderStatus::NeedsRefund => 'rust',
        $shownStatus === App\Enums\OrderStatus::Paid => 'cream',
        in_array($shownStatus, [App\Enums\OrderStatus::Shipping, App\Enums\OrderStatus::ReadyForPickup], true) => 'gold',
        default => 'neutral',
    };
@endphp

<span {{ $attributes->class(['badge', "badge--{$tone}"]) }}>{{ $hasFailedCourier ? 'Kurir '.Str::lower($order->delivery->status->label()) : $shownStatus->label() }}</span>
