<?php

namespace App\Http\Requests\Admin;

use App\Enums\CoffeeType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah/ubah produk oleh admin (PRD A2).
 *
 * Stok sengaja tidak ada di sini: stok hanya berubah lewat mutasi (PRD Aturan 4).
 */
class ProductRequest extends FormRequest
{
    /**
     * Akses sudah dijaga middleware `role:admin` di route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')->ignore($this->route('product'))],
            'type' => ['required', Rule::enum(CoffeeType::class)],
            'origin' => ['required', 'string', 'max:255'],
            'price_per_kg' => ['required', 'integer', 'min:1', 'max:100000000'],
            'min_order_kg' => ['required', 'integer', 'min:50', 'max:100000'],
            'min_stock_kg' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama produk',
            'type' => 'jenis kopi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'min_order_kg.min' => 'Minimal order tidak boleh kurang dari 50 kg.',
            'price_per_kg.min' => 'Harga per kg harus lebih dari 0.',
        ];
    }

    /**
     * Checkbox yang tidak dicentang tidak terkirim; anggap false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
