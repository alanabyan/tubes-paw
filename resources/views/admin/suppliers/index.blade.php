{{-- Supplier (desain Figma "Supplier"): form tambah dan ubah terbuka di dalam daftar. $formSupplier null berarti tidak ada form yang terbuka. --}}
@php
    $isCreating = $formSupplier && ! $formSupplier->exists;
    // Baris yang diubah bisa tidak ada di halaman ini bila alamatnya dibuka langsung; formnya lalu tampil di atas daftar.
    $isFormOnTop = $formSupplier && ! $suppliers->contains($formSupplier);
    $page = $suppliers->currentPage() > 1 ? ['page' => $suppliers->currentPage()] : [];
@endphp

<x-layouts.panel
    :title="match (true) { $isCreating => 'Tambah supplier', (bool) $formSupplier => 'Ubah: '.$formSupplier->name, default => 'Supplier' }"
    heading="Supplier"
    subtitle="Pemasok biji kopi yang bisa dipilih saat mengajukan restok."
>
    @unless ($isCreating)
        <x-slot:actions>
            <a href="{{ route('admin.suppliers.create') }}" class="btn btn--primary">Tambah supplier</a>
        </x-slot:actions>
    @endunless

    @error('supplier')
        <p class="site-flash site-flash--error" role="alert">{{ $message }}</p>
    @enderror

    <div class="supplier-list">
        @if ($isFormOnTop)
            @include('admin.suppliers._form', ['supplier' => $formSupplier])
        @endif

        @if ($suppliers->isNotEmpty())
            <ul>
                @foreach ($suppliers as $supplier)
                    @if ($formSupplier?->is($supplier))
                        <li class="supplier-list__form">@include('admin.suppliers._form')</li>
                        @continue
                    @endif
                    <li class="supplier-list__row" data-supplier-row="{{ $supplier->id }}">
                        <div class="supplier-list__name">
                            <h2>{{ $supplier->name }}</h2>
                            <p>{{ $supplier->address ?? 'Alamat belum diisi' }}</p>
                        </div>
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supplier->phone) }}" class="supplier-list__phone figure">{{ $supplier->phone }}</a>
                        <p class="supplier-list__usage">{{ $supplier->restock_requests_count > 0 ? $supplier->restock_requests_count.' pengajuan restok' : 'Belum ada pengajuan restok' }}</p>
                        <div class="supplier-list__actions">
                            @if ($supplier->restock_requests_count === 0)
                                <form method="POST" action="{{ route('admin.suppliers.destroy', ['supplier' => $supplier, ...$page]) }}" data-confirm="Hapus supplier {{ $supplier->name }}?" onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--ghost btn--sm" aria-label="Hapus {{ $supplier->name }}">Hapus</button>
                                </form>
                            @endif
                            <a href="{{ route('admin.suppliers.edit', ['supplier' => $supplier, ...$page]) }}" class="btn btn--secondary btn--sm" aria-label="Ubah {{ $supplier->name }}">Ubah</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @elseif (! $formSupplier)
            <p class="order-list__empty">Belum ada supplier. Tambahkan pemasok pertama supaya restok bisa diajukan.</p>
        @endif

        <x-panel-pagination :paginator="$suppliers" />
    </div>
</x-layouts.panel>
