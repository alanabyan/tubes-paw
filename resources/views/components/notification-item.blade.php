@props(['notification', 'compact' => false])

{{-- Satu notifikasi. Klik = tandai dibaca lalu buka halaman tujuannya. --}}
@php
    $data = $notification->data;
    $isUnread = $notification->read_at === null;
@endphp

<form method="POST" action="{{ route('notifications.open', $notification->id) }}">
    @csrf
    <button type="submit" @class(['notice', 'is-compact' => $compact, 'is-unread' => $isUnread, 'is-danger' => ($data['level'] ?? null) === 'danger'])>
        <span class="notice__title">
            {{ $data['title'] ?? 'Notifikasi' }}
            @if ($isUnread)<span class="visually-hidden">(belum dibaca)</span>@endif
        </span>
        <span class="notice__message">{{ $data['message'] ?? '' }}</span>
        <span class="notice__time">{{ $compact ? $notification->created_at->diffForHumans() : $notification->created_at->translatedFormat('H.i') }}</span>
    </button>
</form>
