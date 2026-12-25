<x-error-page code="403" title="Akses ditolak">
    {{ $exception->getMessage() ?: 'Anda tidak punya akses ke halaman ini.' }}

    <x-slot:actions>
        <a href="{{ auth()->user()?->dashboardUrl() ?? route('login') }}" class="btn btn--primary">{{ auth()->check() ? 'Kembali ke dashboard saya' : 'Ke halaman masuk' }}</a>
    </x-slot:actions>
</x-error-page>
