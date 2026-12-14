@props(['notification', 'compact' => false])

{{-- Satu notifikasi. Klik = tandai dibaca lalu buka halaman tujuannya. --}}
@php
    $data = $notification->data;
    $isUnread = $notification->read_at === null;
@endphp

<form method="POST" action="{{ route('notifications.open', $notification->id) }}">
    @csrf
    <button type="submit" @class([
        'flex w-full gap-3 text-left transition hover:bg-kopi-50',
        'px-4 py-3' => $compact,
        'px-5 py-4' => ! $compact,
        'bg-amber-50/50' => $isUnread,
    ])>
        <span @class([
            'mt-1.5 size-2 shrink-0 rounded-full',
            'bg-red-500' => $isUnread && ($data['level'] ?? null) === 'danger',
            'bg-amber-500' => $isUnread && ($data['level'] ?? null) !== 'danger',
            'bg-transparent' => ! $isUnread,
        ]) aria-hidden="true"></span>

        <span class="flex min-w-0 flex-col gap-0.5">
            <span @class(['text-sm text-kopi-950', 'font-semibold' => $isUnread, 'font-medium' => ! $isUnread])>
                {{ $data['title'] ?? 'Notifikasi' }}
                @if ($isUnread)<span class="sr-only">(belum dibaca)</span>@endif
            </span>
            <span @class(['text-sm text-stone-600', 'line-clamp-2' => $compact])>{{ $data['message'] ?? '' }}</span>
            <span class="text-xs text-stone-400">{{ $notification->created_at->diffForHumans() }}</span>
        </span>
    </button>
</form>
