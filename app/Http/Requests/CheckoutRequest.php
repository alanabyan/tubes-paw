<?php

namespace App\Http\Requests;

use App\Enums\DeliveryType;
use App\Enums\VirtualAccountBank;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/**
 * Data pemesan saat checkout tamu (PRD C3).
 *
 * Fase 2 baru melayani ambil di tempat; pilihan antar Lalamove dibuka di fase 4.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan no. HP ke format 08xxxx dan email ke huruf kecil sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_name' => trim((string) $this->input('customer_name')),
            'phone' => self::normalizePhone((string) $this->input('phone')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * Ubah +62 / 62 / 0 di depan menjadi 0 dan buang spasi, titik, atau tanda hubung.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[\s.\-()]/', '', $phone) ?? '';

        return preg_replace('/^(\+62|62)/', '0', $digits) ?? $digits;
    }

    /**
     * @return array<string, array<int, ValidationRule|string|In>>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'delivery_type' => ['required', Rule::in([DeliveryType::Pickup->value])],
            'bank' => ['required', Rule::enum(VirtualAccountBank::class)],
            'expected_total' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_name' => 'nama',
            'phone' => 'no. HP',
            'email' => 'email',
            'delivery_type' => 'cara pengambilan',
            'bank' => 'bank Virtual Account',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'No. HP harus nomor Indonesia yang valid, contoh 081234567890.',
            'delivery_type.in' => 'Saat ini pesanan hanya bisa diambil di tempat. Pengiriman Lalamove segera hadir.',
        ];
    }

    /**
     * @return array{customer_name: string, phone: string, email: string}
     */
    public function customer(): array
    {
        return $this->only(['customer_name', 'phone', 'email']);
    }
}
