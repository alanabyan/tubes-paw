<x-error-page code="429" title="Terlalu banyak percobaan">
    Tunggu {{ (int) ($exception->getHeaders()['Retry-After'] ?? 60) }} detik, lalu coba lagi.

    <x-slot:actions>
        <a href="{{ url()->previous(route('home')) }}" class="btn btn--primary">Kembali</a>
    </x-slot:actions>
</x-error-page>
