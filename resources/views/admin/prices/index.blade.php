{{-- Harga (desain Figma "Harga"): harga tiap produk di kiri, riwayat perubahannya di kartu kanan. --}}
<x-layouts.panel title="Harga" subtitle="Pesanan yang sudah dibuat tetap memakai harga saat dipesan.">
    <div class="order-detail order-detail--task">
        <section class="price-list" aria-label="Harga saat ini">
            @if ($products->isEmpty())
                <p class="order-section__empty">Belum ada produk. <a href="{{ route('admin.products.create') }}">Tambah produk</a> dulu, lalu atur harganya di sini.</p>
            @else
                <table class="price-table">
                    <thead>
                        <tr>
                            <th scope="col">Produk</th>
                            <th scope="col" class="is-num">Sekarang, per kg</th>
                            <th scope="col">Harga baru, per kg</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            @php
                                $rowErrors = $errors->getBag(App\Http\Requests\Admin\UpdatePriceRequest::errorBagFor($product->id));
                                $inputId = 'price-'.$product->id;
                                $currentPrice = Illuminate\Support\Number::format($product->price_per_kg, locale: 'id');
                            @endphp
                            <tr data-price-row="{{ $product->id }}">
                                <td class="price-table__name">
                                    <strong>{{ $product->name }}</strong>
                                    <span>{{ $product->origin }}</span>
                                    @unless ($product->is_active)
                                        <span class="badge">Nonaktif</span>
                                    @endunless
                                </td>
                                <td class="price-table__current is-num figure"><x-rupiah :value="$product->price_per_kg" /></td>
                                <td class="price-table__new">
                                    <form method="POST" action="{{ route('admin.prices.update', $product) }}" data-price-form novalidate>
                                        @csrf
                                        @method('PATCH')
                                        @if ($filteredProductId)
                                            <input type="hidden" name="produk" value="{{ $filteredProductId }}">
                                        @endif
                                        <label for="{{ $inputId }}" class="visually-hidden">Harga baru per kg untuk {{ $product->name }}</label>
                                        <div @class(['field__control', 'is-invalid' => $rowErrors->any()])>
                                            <input
                                                id="{{ $inputId }}"
                                                name="price_per_kg"
                                                type="text"
                                                inputmode="numeric"
                                                autocomplete="off"
                                                required
                                                value="{{ $rowErrors->any() ? old('price_per_kg') : $currentPrice }}"
                                                data-current-price="{{ $currentPrice }}"
                                                class="field__input figure"
                                                @if ($rowErrors->any()) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif
                                            >
                                            <span class="field__prefix" aria-hidden="true">Rp</span>
                                        </div>
                                        <button type="submit" class="btn btn--secondary btn--sm" aria-label="Simpan harga {{ $product->name }}">Simpan</button>
                                        @if ($rowErrors->any())
                                            <p id="{{ $inputId }}-error" class="field__error" role="alert">{{ $rowErrors->first('price_per_kg') }}</p>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="price-history" aria-labelledby="price-history-heading">
            <h2 id="price-history-heading">Riwayat harga</h2>

            <form method="GET" action="{{ route('admin.prices.index') }}" class="field">
                <label for="produk" class="field__label">Produk</label>
                <div class="field__control">
                    <select id="produk" name="produk" onchange="this.form.requestSubmit()" class="field__input">
                        <option value="">Semua produk</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected($filteredProductId === $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <noscript><button type="submit" class="btn btn--secondary btn--sm">Terapkan</button></noscript>
            </form>

            @if ($history->isEmpty())
                <p class="price-history__empty">Belum ada riwayat harga.</p>
            @else
                <ol class="price-history__list">
                    @foreach ($history as $price)
                        @php
                            $change = $price->previous_price === null ? null : $price->price_per_kg - (int) $price->previous_price;
                            $isCurrent = $price->effective_to === null;
                        @endphp
                        <li @class(['is-past' => ! $isCurrent]) data-history-row>
                            <div>
                                <strong>{{ $price->product->name }}</strong>
                                <span>{{ $price->periodLabel() }}</span>
                                <span>{{ $price->changedBy ? 'Diubah '.$price->changedBy->name : 'Dicatat sistem' }}</span>
                            </div>
                            <div class="price-history__value figure">
                                <strong><x-rupiah :value="$price->price_per_kg" /></strong>
                                <span>
                                    @if ($change === null)
                                        Harga awal
                                    @elseif ($change === 0)
                                        Harga tetap
                                    @else
                                        {{ $change > 0 ? '+' : '−' }}<x-rupiah :value="abs($change)" />
                                    @endif
                                </span>
                                @if ($isCurrent)
                                    <span class="badge badge--cream">Berlaku</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif

            <x-panel-pagination :paginator="$history" />
        </section>
    </div>
</x-layouts.panel>
