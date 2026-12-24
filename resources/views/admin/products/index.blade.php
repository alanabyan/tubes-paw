{{-- Daftar produk (desain Figma "Produk"): dikelompokkan per jenis kopi, stok dibaca terhadap batas minimumnya. --}}
<x-layouts.panel title="Produk" subtitle="Produk nonaktif tidak tampil di katalog, tetapi riwayatnya tetap tersimpan.">
    <x-slot:actions>
        <a href="{{ route('admin.products.create') }}" class="btn btn--primary">Tambah produk</a>
    </x-slot:actions>

    <div class="product-list">
        @if ($products->isNotEmpty() || $search !== '')
            <x-product-search :action="route('admin.products.index')" :value="$search" />
        @endif
        @if ($search !== '')
            <p class="product-search__result" role="status">{{ $products->total() }} produk cocok dengan “{{ $search }}”. <a href="{{ route('admin.products.index') }}">Hapus pencarian</a></p>
        @endif

        @if ($products->isEmpty() && $search !== '')
            <p class="order-list__empty">Tidak ada produk yang cocok. Coba kata yang lebih pendek, misalnya “gayo”.</p>
        @elseif ($products->isEmpty())
            <p class="order-list__empty">Belum ada produk. Produk yang ditambahkan akan tampil di katalog setelah stoknya masuk.</p>
        @else
            <table class="product-table">
                @foreach ($productsByType as $typeLabel => $typeProducts)
                    <tbody>
                        <tr class="product-table__head">
                            <th scope="rowgroup" colspan="2"><h2>{{ $typeLabel }}</h2></th>
                            <th scope="col" class="is-num">Harga per kg</th>
                            <th scope="col">Stok dan batas minimum</th>
                            <th scope="col" class="is-num">Min. order</th>
                            <th scope="col"><span class="visually-hidden">Tindakan</span></th>
                        </tr>
                        @foreach ($typeProducts as $product)
                            <tr @class(['product-table__row', 'is-inactive' => ! $product->is_active]) data-product-row="{{ $product->id }}">
                                <td class="product-table__photo">
                                    @if ($product->thumbnailUrl())
                                        <img src="{{ $product->thumbnailUrl() }}" width="72" height="72" alt="" loading="lazy">
                                    @else
                                        <span class="product-table__blank" aria-hidden="true"><x-panel-icon name="coffee" /></span>
                                    @endif
                                </td>
                                <td class="product-table__name">
                                    <strong>{{ $product->name }}</strong>
                                    <span>{{ $product->origin }}</span>
                                    @unless ($product->is_active)
                                        <span class="badge">Nonaktif</span>
                                    @endunless
                                </td>
                                <td class="product-table__price is-num figure"><x-rupiah :value="$product->price_per_kg" /></td>
                                <td class="product-table__stock">
                                    <span class="product-table__amount figure">
                                        <x-kg :value="$product->stock_kg" />
                                        @if ($product->isLowStock())
                                            <span class="badge badge--rust">Menipis</span>
                                        @endif
                                    </span>
                                    <x-stock-bar :product="$product" :scale="$stockScale" />
                                    <span class="product-table__min figure">Batas <x-kg :value="$product->min_stock_kg" /></span>
                                </td>
                                <td class="product-table__order is-num figure"><x-kg :value="$product->min_order_kg" /></td>
                                <td class="product-table__actions">
                                    <div>
                                        <a href="{{ route('admin.products.stock', $product) }}" class="btn btn--secondary btn--sm" aria-label="Stok {{ $product->name }}">Stok</a>
                                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn--secondary btn--sm" aria-label="Ubah {{ $product->name }}">Ubah</a>
                                        <form method="POST" action="{{ route('admin.products.toggle-active', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn--ghost btn--sm" aria-label="{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $product->name }}">{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        @endif

        <x-panel-pagination :paginator="$products" />
    </div>
</x-layouts.panel>
