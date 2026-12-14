{{-- Ikon lonceng + daftar singkat notifikasi terbaru di header panel. Tanpa JS (memakai <details>). --}}
@php
    $user = auth()->user();
    $unreadCount = $user->unreadNotifications()->count();
    $latest = $user->notifications()->limit(5)->get();
@endphp

<details class="group relative" data-notification-bell>
    <summary
        class="relative flex size-9 cursor-pointer list-none items-center justify-center rounded-lg text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-100 [&::-webkit-details-marker]:hidden"
        aria-label="Notifikasi{{ $unreadCount ? ", {$unreadCount} belum dibaca" : '' }}"
    >
        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -top-1.5 -right-1.5 min-w-5 rounded-full bg-red-600 px-1 text-center text-[11px] leading-5 font-semibold text-white tabular-nums" data-unread-count>
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </summary>

    <div class="absolute right-0 z-20 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-kopi-100">
        <div class="flex items-center justify-between border-b border-kopi-100 px-4 py-3">
            <span class="text-sm font-semibold text-kopi-900">Notifikasi</span>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-kopi-700 hover:underline">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        @if ($latest->isEmpty())
            <p class="px-4 py-6 text-center text-sm text-stone-500">Belum ada notifikasi.</p>
        @else
            <ul class="max-h-96 divide-y divide-kopi-100 overflow-y-auto">
                @foreach ($latest as $notification)
                    <li>
                        <x-notification-item :notification="$notification" compact />
                    </li>
                @endforeach
            </ul>
        @endif

        <a href="{{ route('notifications.index') }}" class="block border-t border-kopi-100 px-4 py-2.5 text-center text-sm font-medium text-kopi-800 hover:bg-kopi-50">Lihat semua</a>
    </div>
</details>
