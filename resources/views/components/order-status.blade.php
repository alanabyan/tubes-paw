@props(['order'])

@php
    $status = $order->status;
    // Pesanan menunggu bayar yang sudah lewat batas waktu tampil sebagai kedaluwarsa
    // walau cron belum sempat mengubah statusnya.
    $shownStatus = $status === App\Enums\OrderStatus::PendingPayment && ! $order->isAwaitingPayment()
        ? App\Enums\OrderStatus::Expired
        : $status;
@endphp

<span {{ $attributes->class([
    'inline-block w-fit rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-amber-100 text-amber-800' => $shownStatus === App\Enums\OrderStatus::PendingPayment,
    'bg-sky-100 text-sky-800' => in_array($shownStatus, [App\Enums\OrderStatus::Paid, App\Enums\OrderStatus::Shipping, App\Enums\OrderStatus::ReadyForPickup], true),
    'bg-emerald-100 text-emerald-700' => in_array($shownStatus, [App\Enums\OrderStatus::Delivered, App\Enums\OrderStatus::PickedUp], true),
    'bg-red-100 text-red-800' => $shownStatus === App\Enums\OrderStatus::NeedsRefund,
    'bg-stone-100 text-stone-600' => in_array($shownStatus, [App\Enums\OrderStatus::Expired, App\Enums\OrderStatus::Failed, App\Enums\OrderStatus::Refunded], true),
]) }}>{{ $shownStatus->label() }}</span>
