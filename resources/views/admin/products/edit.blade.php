<x-layouts.panel :title="'Ubah: '.$product->name" :heading="$product->name" subtitle="Ubah data produk">
    <x-slot:back><a href="{{ route('admin.products.index') }}">Semua produk</a></x-slot:back>
    @unless ($product->is_active)
        <x-slot:badge><span class="badge">Nonaktif</span></x-slot:badge>
    @endunless

    <div class="order-detail">
        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="panel-form" novalidate>
            @csrf
            @method('PUT')

            @include('admin.products._form')

            <div class="panel-form__buttons">
                <button type="submit" class="btn btn--primary">Simpan perubahan</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>

        <aside>
            <section class="order-facts">
                <h2>Stok saat ini</h2>
                <p class="stock-now figure"><x-kg :value="$product->stock_kg" /></p>
                <p><a href="{{ route('admin.products.stock', $product) }}">Riwayat dan penyesuaian stok</a></p>
            </section>

            <section class="order-facts">
                <h2>Riwayat harga</h2>
                @if ($priceHistory->isEmpty())
                    <p class="field__hint">Belum ada riwayat.</p>
                @else
                    <ol class="price-log">
                        @foreach ($priceHistory as $price)
                            <li>
                                <span class="price-log__value figure"><x-rupiah :value="$price->price_per_kg" /></span>
                                @if ($price->effective_to === null)
                                    <span class="badge badge--cream">Berlaku</span>
                                @endif
                                <span class="price-log__meta">{{ $price->effective_from->translatedFormat('j M Y, H.i') }}{{ $price->changedBy ? ', '.$price->changedBy->name : '' }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.panel>
