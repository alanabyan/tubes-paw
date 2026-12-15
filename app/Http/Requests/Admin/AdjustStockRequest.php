<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi penyesuaian stok manual oleh admin (koreksi hasil hitung fisik, barang rusak, dll).
 */
class AdjustStockRequest extends FormRequest
{
    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    /**
     * Akses sudah dijaga middleware `role:admin` di route.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['note' => trim((string) $this->input('note'))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in([self::DIRECTION_IN, self::DIRECTION_OUT])],
            'qty_kg' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,2'],
            'note' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'direction' => 'jenis penyesuaian',
            'qty_kg' => 'jumlah',
            'note' => 'alasan',
        ];
    }

    /**
     * Jumlah bertanda: positif untuk stok masuk, negatif untuk stok keluar.
     */
    public function signedQtyKg(): float
    {
        $qtyKg = (float) $this->input('qty_kg');

        return $this->input('direction') === self::DIRECTION_OUT ? -$qtyKg : $qtyKg;
    }
}
