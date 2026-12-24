<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Verifikasi pemilik pesanan dengan kode pesanan + no. HP atau email (PRD C6).
 */
class TrackOrderRequest extends FormRequest
{
    /**
     * Form ini juga ada di Beranda, yang tidak menampilkan pesan kesalahan.
     */
    protected $redirectRoute = 'orders.track';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->input('code'))),
            'contact' => trim((string) $this->input('contact')),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30'],
            'contact' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode pesanan',
            'contact' => 'no. HP atau email',
        ];
    }

    /**
     * Pesanan yang kode dan kontaknya cocok, atau null.
     *
     * Kontak dicocokkan sebagai email (huruf kecil) atau no. HP (format 08xxxx).
     */
    public function matchingOrder(): ?Order
    {
        $contact = $this->string('contact')->value();

        return Order::query()
            ->where('code', $this->string('code')->value())
            ->where(function ($query) use ($contact): void {
                $query->where('email', mb_strtolower($contact))
                    ->orWhere('phone', CheckoutRequest::normalizePhone($contact));
            })
            ->first();
    }
}
