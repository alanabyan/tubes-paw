<?php

namespace App\Http\Requests;

use App\Enums\DeliveryType;
use App\Enums\VirtualAccountBank;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Data pemesan saat checkout tamu (PRD C3).
 *
 * Untuk antar Lalamove, pelanggan wajib mengisi alamat dan menandai titik di peta.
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
            'dropoff_address' => trim((string) $this->input('dropoff_address')),
            'dropoff_building' => trim((string) $this->input('dropoff_building')),
            'dropoff_unit' => trim((string) $this->input('dropoff_unit')),
            'dropoff_note' => trim((string) $this->input('dropoff_note')),
        ]);
    }

    /**
     * Blok/gedung, nomor rumah/unit, dan catatan kurir (kolom opsional di desain Figma P3)
     * digabung ke alamat antar, jadi admin dan kurir Lalamove membaca satu alamat lengkap.
     */
    protected function passedValidation(): void
    {
        if (! $this->wantsDelivery()) {
            return;
        }

        $this->merge(['dropoff_address' => self::composeAddress(
            $this->string('dropoff_address')->value(),
            $this->string('dropoff_building')->value(),
            $this->string('dropoff_unit')->value(),
            $this->string('dropoff_note')->value(),
        )]);
    }

    /**
     * Contoh: "Jl. Merdeka 1, Gambir, Blok B, No. 12. Catatan: pagar hitam".
     */
    public static function composeAddress(string $address, string $building = '', string $unit = '', string $note = ''): string
    {
        $composed = implode(', ', array_filter([$address, $building, $unit], fn (string $part): bool => $part !== ''));

        return $note === '' ? $composed : $composed.'. Catatan: '.$note;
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
     * @return array<string, array<int, ValidationRule|string|Enum>>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'delivery_type' => ['required', Rule::enum(DeliveryType::class)],
            // Kotak kasar wilayah Indonesia; area layanan sebenarnya dicek Lalamove saat quotation.
            'dropoff_address' => ['exclude_unless:delivery_type,delivery', 'required', 'string', 'min:10', 'max:500'],
            'dropoff_lat' => ['exclude_unless:delivery_type,delivery', 'required', 'numeric', 'between:-11,6'],
            'dropoff_lng' => ['exclude_unless:delivery_type,delivery', 'required', 'numeric', 'between:95,141'],
            'dropoff_building' => ['exclude_unless:delivery_type,delivery', 'nullable', 'string', 'max:100'],
            'dropoff_unit' => ['exclude_unless:delivery_type,delivery', 'nullable', 'string', 'max:50'],
            'dropoff_note' => ['exclude_unless:delivery_type,delivery', 'nullable', 'string', 'max:200'],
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
            'dropoff_address' => 'alamat antar',
            'dropoff_lat' => 'titik lokasi',
            'dropoff_lng' => 'titik lokasi',
            'dropoff_building' => 'blok / gedung',
            'dropoff_unit' => 'nomor rumah / unit',
            'dropoff_note' => 'catatan untuk kurir',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'No. HP harus nomor Indonesia yang valid, contoh 081234567890.',
            'dropoff_lat.required' => 'Tandai titik lokasi antar di peta.',
            'dropoff_lng.required' => 'Tandai titik lokasi antar di peta.',
            'dropoff_lat.between' => 'Titik lokasi harus berada di Indonesia.',
            'dropoff_lng.between' => 'Titik lokasi harus berada di Indonesia.',
        ];
    }

    public function wantsDelivery(): bool
    {
        return $this->input('delivery_type') === DeliveryType::Delivery->value;
    }

    /**
     * @return array{customer_name: string, phone: string, email: string}
     */
    public function customer(): array
    {
        return $this->only(['customer_name', 'phone', 'email']);
    }
}
