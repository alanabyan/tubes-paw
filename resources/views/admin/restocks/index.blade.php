{{-- Restok (desain Figma "Restok"): barang yang ditunggu di kartu atas, pengajuan lain di kiri, form pengajuan di kanan. --}}
<x-layouts.panel
    title="Restok"
    :subtitle="$incoming->isNotEmpty() ? 'Barang yang sudah disetujui owner dan belum dicatat datang.' : 'Ajukan restok ke owner, lalu catat jumlah yang datang setelah disetujui.'"
>
    @if ($incoming->isNotEmpty())
        <ul class="restock-incoming" aria-label="Menunggu barang datang">
            @foreach ($incoming as $restock)
                @php
                    $rowErrors = $errors->getBag(App\Http\Requests\Admin\ReceiveRestockRequest::errorBagFor($restock->id));
                    $inputId = 'received-'.$restock->id;
                @endphp
                <li>
                    <div>
                        <h2>{{ $restock->product->name }}</h2>
                        <p><x-kg :value="$restock->requested_kg" /> dari {{ $restock->supplier->name }}</p>
                        <p class="restock-meta">Diajukan {{ $restock->requestedBy->name }}, {{ $restock->created_at->translatedFormat('j M Y') }}.{{ $restock->approvedBy ? ' Disetujui '.$restock->approvedBy->name.'.' : '' }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.restocks.receive', $restock) }}" novalidate>
                        @csrf
                        @method('PATCH')
                        <div class="field">
                            <label for="{{ $inputId }}" class="field__label">Jumlah yang datang<span class="visually-hidden"> untuk {{ $restock->product->name }}</span></label>
                            <div @class(['field__control', 'is-invalid' => $rowErrors->any()])>
                                <input
                                    id="{{ $inputId }}"
                                    name="received_kg"
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    inputmode="decimal"
                                    required
                                    value="{{ $rowErrors->any() ? old('received_kg') : (float) $restock->requested_kg }}"
                                    class="field__input figure"
                                    @if ($rowErrors->any()) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
                                >
                                <span class="field__suffix">kg</span>
                            </div>
                        </div>
                        <button type="submit" @class(['btn', 'btn--primary' => $loop->first, 'btn--secondary' => ! $loop->first])>Catat diterima</button>
                        @if ($rowErrors->any())
                            <p id="{{ $inputId }}-error" class="field__error" role="alert">{{ $rowErrors->first('received_kg') }}</p>
                        @endif
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="order-detail order-detail--task">
        <section id="pengajuan" class="restock-list" aria-labelledby="restocks-heading">
            <div class="order-section__head">
                <h2 id="restocks-heading">{{ $incoming->isNotEmpty() ? 'Pengajuan lain' : 'Pengajuan' }}</h2>
            </div>

            @if ($restocks->isNotEmpty() || $search !== '')
                <x-product-search :action="route('admin.restocks.index').'#pengajuan'" :value="$search" />
            @endif
            @if ($search !== '')
                <p class="product-search__result" role="status">{{ $restocks->total() }} pengajuan cocok dengan “{{ $search }}”. <a href="{{ route('admin.restocks.index') }}#pengajuan">Hapus pencarian</a></p>
            @endif

            @if ($restocks->isEmpty() && $search !== '')
                <p class="order-section__empty">Tidak ada pengajuan untuk produk itu. Coba kata yang lebih pendek, misalnya “gayo”.</p>
            @elseif ($restocks->isEmpty())
                <p class="order-section__empty">{{ $incoming->isNotEmpty() ? 'Tidak ada pengajuan lain.' : 'Belum ada pengajuan restok.' }}</p>
            @else
                <ul>
                    @foreach ($restocks as $restock)
                        <li>
                            <div class="restock-list__name">
                                <strong>{{ $restock->product->name }}</strong>
                                <span>{{ $restock->supplier->name }}</span>
                                <span class="restock-meta">Diajukan {{ $restock->requestedBy->name }}, {{ $restock->created_at->translatedFormat('j M Y') }}</span>
                            </div>
                            <strong class="restock-list__amount figure"><x-kg :value="$restock->requested_kg" /></strong>
                            <div class="restock-list__status">
                                <x-restock-status :status="$restock->status" />
                                @if ($restock->status === App\Enums\RestockStatus::Received)
                                    <span class="restock-meta"><x-kg :value="$restock->received_kg" /> diterima, {{ $restock->updated_at->translatedFormat('j M Y') }}</span>
                                @elseif ($restock->status === App\Enums\RestockStatus::Rejected && $restock->approvedBy)
                                    <span class="restock-meta">Ditolak {{ $restock->approvedBy->name }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-panel-pagination :paginator="$restocks" />
        </section>

        <section id="ajukan" class="restock-form" aria-labelledby="request-heading">
            <h2 id="request-heading">Ajukan restok</h2>

            @if ($products->isEmpty())
                <p>Belum ada produk. <a href="{{ route('admin.products.create') }}">Tambah produk</a> dulu sebelum mengajukan restok.</p>
            @elseif ($suppliers->isEmpty())
                <p>Belum ada supplier. <a href="{{ route('admin.suppliers.create') }}">Tambah supplier</a> dulu sebelum mengajukan restok.</p>
            @else
                @php
                    $selectedProductId = (int) old('product_id', $selectedProductId);
                    $selectedSupplierId = (int) old('supplier_id');
                    $formatKg = fn (string $kg): string => Illuminate\Support\Number::format((float) $kg, maxPrecision: 2, locale: 'id').' kg';
                    $stockNote = function (App\Models\Product $product) use ($formatKg): string {
                        $runningRestock = $product->restockRequests->first();

                        return 'Stok '.$formatKg($product->stock_kg).($product->isLowStock() ? ', menipis.' : '.')
                            .($runningRestock ? ' Restok '.$formatKg($runningRestock->requested_kg).' masih berjalan.' : '');
                    };
                    $selectedProduct = $products->firstWhere('id', $selectedProductId);
                    [$lowStockProducts, $otherProducts] = $products->partition(fn (App\Models\Product $product): bool => $product->isLowStock());
                @endphp
                <form method="POST" action="{{ route('admin.restocks.store') }}" novalidate>
                    @csrf

                    <div class="field">
                        <label for="product_id" class="field__label">Produk</label>
                        <div @class(['field__control', 'is-invalid' => $errors->has('product_id')])>
                            <select id="product_id" name="product_id" class="field__input" required data-stock-select data-product-picker aria-describedby="product_id-desc" @error('product_id') aria-invalid="true" @enderror>
                                <option value="" data-stock-note="" @selected(! $selectedProduct)>Pilih produk</option>
                                @foreach (['Stok menipis' => $lowStockProducts, 'Stok aman' => $otherProducts] as $groupLabel => $groupProducts)
                                    @if ($groupProducts->isNotEmpty())
                                        <optgroup label="{{ $groupLabel }}">
                                            @foreach ($groupProducts as $product)
                                                <option value="{{ $product->id }}" @selected($selectedProductId === $product->id) data-stock-note="{{ $stockNote($product) }}" data-stock="{{ $formatKg($product->stock_kg) }}" data-origin="{{ $product->origin }}">{{ $product->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div id="product_id-desc">
                            @error('product_id')
                                <p class="field__error" role="alert">{{ $message }}</p>
                            @enderror
                            <p class="field__hint" aria-live="polite" data-stock-note-output>{{ $selectedProduct ? $stockNote($selectedProduct) : '' }}</p>
                        </div>
                    </div>

                    <div class="field">
                        <label for="supplier_id" class="field__label">Supplier</label>
                        <div @class(['field__control', 'is-invalid' => $errors->has('supplier_id')])>
                            <select id="supplier_id" name="supplier_id" class="field__input" required @error('supplier_id') aria-invalid="true" aria-describedby="supplier_id-desc" @enderror>
                                <option value="" @selected(! $selectedSupplierId)>Pilih supplier</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected($selectedSupplierId === $supplier->id)>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('supplier_id')
                            <p id="supplier_id-desc" class="field__error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-site.field name="requested_kg" label="Jumlah" type="number" required min="0.01" step="0.01" inputmode="decimal" placeholder="Contoh: 500">
                        <span class="field__suffix">kg</span>
                    </x-site.field>

                    <p class="field__hint">Dikirim ke owner untuk disetujui. Stok baru bertambah setelah barang datang dan penerimaannya dicatat.</p>

                    <button type="submit" @class(['btn', 'btn--dark' => $incoming->isNotEmpty(), 'btn--primary' => $incoming->isEmpty()])>Kirim pengajuan</button>
                </form>
            @endif
        </section>
    </div>
</x-layouts.panel>
