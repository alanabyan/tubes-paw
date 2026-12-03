@props(['product'])

{{-- Kartu produk di katalog. Butuh $product dengan scope withReservedKg(). --}}
@php($canOrder = $product->canBeOrdered())
@php($detailUrl = Route::has('catalog.show') ? route('catalog.show', $product) : null)

<article @class([
    'group relative flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-kopi-100 transition',
    'hover:shadow-md hover:ring-kopi-200' => $canOrder,
    'opacity-75' => ! $canOrder,
])>
    <div @class([
        'relative flex h-28 items-center justify-center',
        'bg-linear-to-br from-kopi-300 to-kopi-500' => $product->type === App\Enums\CoffeeType::Arabika,
        'bg-linear-to-br from-kopi-700 to-kopi-950' => $product->type === App\Enums\CoffeeType::Robusta,
    ])>
        <svg viewBox="0 0 24 24" class="size-12 text-white/80" fill="currentColor" aria-hidden="true">
            <path d="M12 2c4.4 0 8 4.5 8 10s-3.6 10-8 10-8-4.5-8-10 3.6-10 8-10Zm-.6 3.2c-1.5 1.7-1.9 3.6-1.1 5.6.6 1.6.6 3.2-.2 4.8-.5 1-.4 1.9.2 2.9.3.4.8.5 1.2.2 2.7-2.1 3.5-6.3 1.8-10.1-.6-1.3-.9-2.5-.8-3.8 0-.6-.7-1-1.1-.6Z"/>
        </svg>
        <span class="absolute top-3 left-3 rounded-full bg-white/90 px-2.5 py-0.5 text-xs font-medium text-kopi-900">{{ $product->type->label() }}</span>
    </div>

    <div class="flex flex-1 flex-col gap-4 p-5">
        <div>
            <h3 class="font-semibold text-stone-900">
                @if ($detailUrl)
                    <a href="{{ $detailUrl }}" class="after:absolute after:inset-0 focus:outline-none">{{ $product->name }}</a>
                @else
                    {{ $product->name }}
                @endif
            </h3>
            <p class="text-sm text-stone-500">{{ $product->origin }}</p>
        </div>

        <p class="text-xl font-semibold text-kopi-900">
            <x-rupiah :value="$product->price_per_kg" /><span class="text-sm font-normal text-stone-500"> / kg</span>
        </p>

        <dl class="mt-auto grid grid-cols-2 gap-2 border-t border-kopi-100 pt-4 text-sm">
            <div>
                <dt class="text-xs text-stone-500">Stok tersedia</dt>
                <dd @class(['font-medium', 'text-red-600' => ! $canOrder])>
                    @if ($canOrder)
                        <x-kg :value="$product->availableStockKg()" />
                    @else
                        Stok habis
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs text-stone-500">Minimal order</dt>
                <dd class="font-medium"><x-kg :value="$product->min_order_kg" /></dd>
            </div>
        </dl>
    </div>
</article>
