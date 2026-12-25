{{-- Semua notifikasi, dikelompokkan per hari. Yang belum dibaca berlatar krem. --}}
<x-layouts.panel title="Notifikasi" :subtitle="$unreadCount > 0 ? $unreadCount.' belum dibaca. Buka salah satu untuk ke halaman terkait.' : 'Pemberitahuan otomatis tentang pesanan, stok, dan restok.'">
    @if ($unreadCount > 0)
        <x-slot:actions>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn--secondary">Tandai semua dibaca</button>
            </form>
        </x-slot:actions>
    @endif

    <div class="notice-list">
        @forelse ($notificationsByDay as $dayLabel => $dayNotifications)
            <section>
                <h2>{{ $dayLabel }}</h2>
                <ul>
                    @foreach ($dayNotifications as $notification)
                        <li><x-notification-item :notification="$notification" /></li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="order-list__empty">Belum ada notifikasi.</p>
        @endforelse

        <x-panel-pagination :paginator="$notifications" />
    </div>
</x-layouts.panel>
