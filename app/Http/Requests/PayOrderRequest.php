<?php

namespace App\Http\Requests;

use App\Enums\VirtualAccountBank;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pilih bank untuk membuat Virtual Account di halaman pesanan.
 */
class PayOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'bank' => ['required', Rule::enum(VirtualAccountBank::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['bank' => 'bank'];
    }
}
