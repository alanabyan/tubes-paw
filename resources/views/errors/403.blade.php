<x-layouts.base title="Akses ditolak" class="flex items-center justify-center p-4">
    <main class="max-w-sm text-center">
        <p class="text-sm font-semibold text-kopi-600">403</p>
        <h1 class="mt-2 text-2xl font-semibold text-kopi-900">Akses ditolak</h1>
        <p class="mt-2 text-sm text-stone-600">{{ $exception->getMessage() ?: 'Anda tidak punya akses ke halaman ini.' }}</p>

        <a href="{{ auth()->user()?->dashboardUrl() ?? route('login') }}" class="mt-6 inline-block rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">
            {{ auth()->check() ? 'Kembali ke dashboard saya' : 'Ke halaman masuk' }}
        </a>
    </main>
</x-layouts.base>
