<x-layouts.base title="Terlalu banyak percobaan" class="flex items-center justify-center p-4">
    <main class="max-w-sm text-center">
        <p class="text-sm font-semibold text-kopi-600">429</p>
        <h1 class="mt-2 text-2xl font-semibold text-kopi-900">Terlalu banyak percobaan</h1>
        <p class="mt-2 text-sm text-stone-600">Tunggu sekitar satu menit, lalu coba lagi.</p>

        <a href="{{ url()->previous(route('catalog.index')) }}" class="mt-6 inline-block rounded-lg bg-kopi-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-kopi-900">
            Kembali
        </a>
    </main>
</x-layouts.base>
