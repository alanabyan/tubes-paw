<x-layouts.public title="Katalog biji kopi">
    <section class="flex flex-col gap-3">
        <h1 class="text-3xl font-semibold tracking-tight text-kopi-950 sm:text-4xl">Biji kopi Nusantara, langsung dari gudang</h1>
        <p class="max-w-2xl text-stone-600">
            Pesan tanpa daftar akun, minimal 50 kg per produk. Bayar lewat Virtual Account, lalu ambil di gudang atau kirim dengan Lalamove.
        </p>
    </section>

    <section class="flex flex-col gap-5" aria-labelledby="katalog-heading">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="katalog-heading" class="text-lg font-semibold text-kopi-900">
                {{ $selectedType ? 'Kopi '.$selectedType->label() : 'Semua produk' }}
                <span class="text-sm font-normal text-stone-500">({{ $products->count() }})</span>
            </h2>

            <nav aria-label="Filter jenis kopi" class="flex gap-1 rounded-xl bg-white p-1 text-sm ring-1 ring-kopi-100">
                <a href="{{ route('catalog.index') }}" @class([
                    'rounded-lg px-3 py-1.5 font-medium transition',
                    'bg-kopi-800 text-white' => ! $selectedType,
                    'text-stone-600 hover:bg-kopi-50' => $selectedType,
                ]) @if (! $selectedType) aria-current="page" @endif>Semua</a>
                @foreach ($types as $type)
                    <a href="{{ route('catalog.index', ['jenis' => $type->value]) }}" @class([
                        'rounded-lg px-3 py-1.5 font-medium transition',
                        'bg-kopi-800 text-white' => $selectedType === $type,
                        'text-stone-600 hover:bg-kopi-50' => $selectedType !== $type,
                    ]) @if ($selectedType === $type) aria-current="page" @endif>{{ $type->label() }}</a>
                @endforeach
            </nav>
        </div>

        @if ($products->isEmpty())
            <p class="rounded-2xl bg-white px-5 py-12 text-center text-sm text-stone-500 ring-1 ring-kopi-100">
                Belum ada produk {{ $selectedType ? $selectedType->label() : '' }} yang tersedia.
            </p>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.public>
