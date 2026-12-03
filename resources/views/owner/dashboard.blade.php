<x-layouts.base title="Dashboard Owner">
    <main class="mx-auto flex max-w-3xl flex-col gap-6 p-6">
        <header class="flex items-center justify-between gap-4">
            <div>
                <p class="text-sm text-stone-500">Dashboard Owner</p>
                <h1 class="text-xl font-semibold text-kopi-900">Halo, {{ auth()->user()->name }}</h1>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg px-3 py-2 text-sm font-medium text-kopi-800 ring-1 ring-kopi-200 transition hover:bg-kopi-100">
                    Keluar
                </button>
            </form>
        </header>

        <p class="rounded-xl bg-white p-6 text-sm text-stone-600 ring-1 ring-kopi-100">
            Halaman ini masih sementara. Isi dashboard owner dibuat di fase berikutnya.
        </p>
    </main>
</x-layouts.base>
