<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pencatatan barang restok yang datang (PRD A4).
 *
 * Pesan error dimasukkan ke error bag per pengajuan supaya hanya muncul di baris yang diisi.
 */
class ReceiveRestockRequest extends FormRequest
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
        $this->errorBag = self::errorBagFor((int) $this->route('restock')?->id);
    }

    public static function errorBagFor(int $restockId): string
    {
        return 'receive'.$restockId;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'received_kg' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['received_kg' => 'jumlah diterima'];
    }
}
