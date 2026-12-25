<x-error-page code="503" title="Website sedang tidak tersedia">
    Kami sedang melakukan perbaikan. Coba lagi beberapa menit lagi.

    <x-slot:actions>
        <a href="{{ route('home') }}" class="btn btn--primary">Coba lagi</a>
    </x-slot:actions>
</x-error-page>
