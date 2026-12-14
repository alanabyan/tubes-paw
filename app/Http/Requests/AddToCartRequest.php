<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Tambah produk ke keranjang (PRD C2). Jumlah dicek terhadap stok tersedia,
 * termasuk jumlah yang sudah ada di keranjang.
 */
class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer'],
            'qty_kg' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['qty_kg' => 'jumlah'];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(Cart $cart): array
    {
        return [
            function (Validator $validator) use ($cart): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $product = Product::query()->active()->withReservedKg()->find($this->integer('product_id'));

                if ($product === null) {
                    $validator->errors()->add('product_id', 'Produk tidak tersedia.');

                    return;
                }

                $totalKg = $cart->quantityOf($product->id) + $this->integer('qty_kg');

                if ($problem = $product->orderQuantityProblem($totalKg)) {
                    $validator->errors()->add('qty_kg', $cart->quantityOf($product->id) > 0
                        ? $problem.' Di keranjang sudah ada '.$cart->quantityOf($product->id).' kg.'
                        : $problem);
                }
            },
        ];
    }
}
