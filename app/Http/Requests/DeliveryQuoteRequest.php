<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Titik antar untuk menghitung ongkir Lalamove di halaman checkout (PRD C4).
 */
class DeliveryQuoteRequest extends FormRequest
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
            'dropoff_lat' => ['required', 'numeric', 'between:-11,6'],
            'dropoff_lng' => ['required', 'numeric', 'between:95,141'],
            'dropoff_address' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dropoff_lat.*' => 'Titik lokasi harus berada di Indonesia.',
            'dropoff_lng.*' => 'Titik lokasi harus berada di Indonesia.',
        ];
    }

    /**
     * Lalamove mewajibkan teks alamat; bila pelanggan belum mengetiknya, pakai keterangan umum.
     */
    public function address(): string
    {
        return trim((string) $this->input('dropoff_address')) ?: 'Titik antar pelanggan';
    }
}
