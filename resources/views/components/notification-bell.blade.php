{{-- Ikon lonceng + daftar singkat notifikasi terbaru di menu panel. Tanpa JS (memakai <details>). --}}
@php
    $user = auth()->user();
    $unreadCount = $user->unreadNotifications()->count();
    $latest = $user->notifications()->limit(5)->get();
@endphp

<details class="bell" data-notification-bell>
    <summary class="panel-account__button" title="Notifikasi" aria-label="Notifikasi{{ $unreadCount ? ", {$unreadCount} belum dibaca" : '' }}">
        <x-panel-icon name="bell" />
        @if ($unreadCount > 0)
            <span class="bell__count" data-unread-count>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </summary>

    <div class="bell__list">
        <div class="bell__head">
            <span>Notifikasi</span>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        @if ($latest->isEmpty())
            <p class="bell__empty">Belum ada notifikasi.</p>
        @else
            <ul>
                @foreach ($latest as $notification)
                    <li>
                        <x-notification-item :notification="$notification" compact />
                    </li>
                @endforeach
            </ul>
        @endif

        <a href="{{ route('notifications.index') }}" class="bell__all">Lihat semua</a>
    </div>
</details>
