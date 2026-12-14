<?php

namespace App\Services;

use App\Enums\VirtualAccountBank;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Klien Midtrans Core API (PRD bagian integrasi Midtrans).
 *
 * Hanya butuh MIDTRANS_SERVER_KEY. Nomor VA ditampilkan di halaman kita
 * sendiri, jadi tidak memakai Snap atau client key.
 */
class Midtrans
{
    public function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Cek signature_key notifikasi: SHA512(order_id + status_code + gross_amount + server key).
     *
     * @param  array<string, mixed>  $payload
     */
    public function hasValidSignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '' || ! is_string($payload['signature_key'] ?? null)) {
            return false;
        }

        $expected = hash('sha512', ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').$serverKey);

        return hash_equals($expected, $payload['signature_key']);
    }

    /**
     * Ambil status transaksi langsung dari Midtrans (GET /v2/{order_id}/status).
     *
     * Bentuk balasannya sama dengan isi notifikasi webhook.
     *
     * @return array<string, mixed>
     *
     * @throws MidtransException
     */
    public function transactionStatus(string $midtransOrderId): array
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            throw new MidtransException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(10)
                ->get($this->baseUrl().'/v2/'.rawurlencode($midtransOrderId).'/status');
        } catch (ConnectionException $exception) {
            throw new MidtransException('Midtrans tidak bisa dihubungi: '.$exception->getMessage(), previous: $exception);
        }

        if ($response->failed() || ! is_string($response->json('transaction_status'))) {
            throw new MidtransException(sprintf(
                'Cek status Midtrans gagal (HTTP %d, status_code %s): %s',
                $response->status(),
                $response->json('status_code', '-'),
                $response->json('status_message', $response->body()),
            ));
        }

        return $response->json();
    }

    /**
     * Buat Virtual Account (POST /v2/charge, payment_type bank_transfer).
     *
     * VA kedaluwarsa tepat di $expiresAt lewat custom_expiry (PRD Aturan 6).
     *
     * @param  array{customer_name: string, email: string, phone: string}  $customer
     * @return array{va_number: string, expires_at: Carbon}
     *
     * @throws MidtransException
     */
    public function chargeVirtualAccount(
        string $midtransOrderId,
        int $amount,
        VirtualAccountBank $bank,
        array $customer,
        CarbonInterface $expiresAt,
    ): array {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            throw new MidtransException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        $now = now();
        $minutes = (int) $now->diffInMinutes($expiresAt);

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(20)
                ->post($this->baseUrl().'/v2/charge', [
                    'payment_type' => 'bank_transfer',
                    'transaction_details' => [
                        'order_id' => $midtransOrderId,
                        'gross_amount' => $amount,
                    ],
                    'bank_transfer' => ['bank' => $bank->value],
                    'customer_details' => [
                        'first_name' => $customer['customer_name'],
                        'email' => $customer['email'],
                        'phone' => $customer['phone'],
                    ],
                    'custom_expiry' => [
                        'order_time' => $now->format('Y-m-d H:i:s O'),
                        'expiry_duration' => $minutes,
                        'unit' => 'minute',
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new MidtransException('Midtrans tidak bisa dihubungi: '.$exception->getMessage(), previous: $exception);
        }

        // Midtrans bisa membalas HTTP 200 dengan status_code error di body.
        if ($response->failed() || $response->json('status_code') !== '201') {
            throw new MidtransException(sprintf(
                'Charge Midtrans gagal (HTTP %d, status_code %s): %s',
                $response->status(),
                $response->json('status_code', '-'),
                $response->json('status_message', $response->body()),
            ));
        }

        $vaNumber = $bank === VirtualAccountBank::Permata
            ? $response->json('permata_va_number')
            : $response->json('va_numbers.0.va_number');

        if (! is_string($vaNumber) || $vaNumber === '') {
            throw new MidtransException('Balasan Midtrans tidak berisi nomor VA.');
        }

        return [
            'va_number' => $vaNumber,
            'expires_at' => $response->json('expiry_time')
                ? Carbon::parse($response->json('expiry_time'), 'Asia/Jakarta')
                : Carbon::instance($expiresAt),
        ];
    }
}
