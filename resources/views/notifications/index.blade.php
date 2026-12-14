<x-layouts.panel title="Notifikasi">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-stone-600">Pemberitahuan otomatis dari sistem, misalnya stok menipis.</p>

        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-100">
                    Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100">
        @if ($notifications->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada notifikasi.</p>
        @else
            <ul class="divide-y divide-kopi-100">
                @foreach ($notifications as $notification)
                    <li><x-notification-item :notification="$notification" /></li>
                @endforeach
            </ul>
        @endif
    </section>

    {{ $notifications->links() }}
</x-layouts.panel>
