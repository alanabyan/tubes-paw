<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Ubah jumlah satu produk di keranjang (PRD C2).
 */
class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Pakai error bag per produk supaya pesan error hanya muncul di baris yang diubah.
     */
    protected function prepareForValidation(): void
    {
        $this->errorBag = self::errorBagFor((int) $this->route('product'));
    }

    public static function errorBagFor(int $productId): string
    {
        return 'cartItem'.$productId;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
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
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $product = Product::query()->active()->withReservedKg()->find((int) $this->route('product'));

                if ($product === null) {
                    $validator->errors()->add('qty_kg', 'Produk tidak tersedia.');

                    return;
                }

                if ($problem = $product->orderQuantityProblem($this->integer('qty_kg'))) {
                    $validator->errors()->add('qty_kg', $problem);
                }
            },
        ];
    }
}
