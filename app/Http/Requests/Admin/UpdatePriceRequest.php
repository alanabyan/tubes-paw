<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Harga per kg baru dari halaman /admin/harga (PRD A9, Aturan 2).
 *
 * Error disimpan per produk supaya hanya baris yang salah yang menampilkan pesan.
 */
class UpdatePriceRequest extends FormRequest
{
    /**
     * Akses sudah dijaga middleware `role:admin` di route.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = self::errorBagFor((int) $this->route('product')?->id);

        $price = $this->input('price_per_kg');

        // Kolomnya menampilkan titik ribuan ("165.000"). Selain pola itu dibiarkan supaya ditolak validasi.
        if (is_string($price) && preg_match('/^\d{1,3}(\.\d{3})+$/', $price)) {
            $this->merge(['price_per_kg' => str_replace('.', '', $price)]);
        }
    }

    public static function errorBagFor(int $productId): string
    {
        return 'price'.$productId;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'price_per_kg' => ['required', 'integer', 'min:1', 'max:100000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['price_per_kg' => 'harga per kg'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'price_per_kg.min' => 'Harga per kg harus lebih dari 0.',
            'price_per_kg.integer' => 'Harga per kg harus angka bulat tanpa koma.',
        ];
    }
}
