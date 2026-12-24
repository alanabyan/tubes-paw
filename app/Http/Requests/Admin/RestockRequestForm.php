<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pengajuan restok oleh admin (PRD A3).
 */
class RestockRequestForm extends FormRequest
{
    /**
     * Akses sudah dijaga middleware `role:admin` di route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Kembali ke form pengajuan, yang di layar sempit berada di bawah daftar.
     */
    public function formUrl(): string
    {
        return route('admin.restocks.index').'#ajukan';
    }

    protected function getRedirectUrl(): string
    {
        return $this->formUrl();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'requested_kg' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'product_id' => 'produk',
            'supplier_id' => 'supplier',
            'requested_kg' => 'jumlah',
        ];
    }
}
