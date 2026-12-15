<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Klien Lalamove API v3 (PRD bagian integrasi Lalamove).
 *
 * Setiap request ditandatangani HMAC-SHA256:
 * Authorization: hmac {key}:{timestamp}:{signature}, dengan
 * signature = HMAC(secret, "{timestamp}\r\n{METHOD}\r\n{path}\r\n\r\n{body}").
 */
class Lalamove
{
    /**
     * Minta quotation (ongkir) dari gudang ke titik antar (POST /v3/quotations).
     *
     * @return array{quotation_id: string, fee: int, expires_at: Carbon, stop_ids: list<string>}
     *
     * @throws LalamoveException
     */
    public function quote(string $serviceType, float $dropoffLat, float $dropoffLng, string $dropoffAddress): array
    {
        $response = $this->request('POST', '/v3/quotations', [
            'data' => [
                'serviceType' => $serviceType,
                'language' => config('services.lalamove.language'),
                'stops' => [
                    [
                        'coordinates' => [
                            'lat' => (string) config('services.warehouse.lat'),
                            'lng' => (string) config('services.warehouse.lng'),
                        ],
                        'address' => (string) config('services.warehouse.address'),
                    ],
                    [
                        'coordinates' => ['lat' => (string) $dropoffLat, 'lng' => (string) $dropoffLng],
                        'address' => $dropoffAddress,
                    ],
                ],
            ],
        ]);

        $total = $response->json('data.priceBreakdown.total');

        if (! is_numeric($total) || ! is_string($response->json('data.quotationId'))) {
            throw new LalamoveException('Balasan quotation Lalamove tidak lengkap.');
        }

        return [
            'quotation_id' => $response->json('data.quotationId'),
            'fee' => (int) round((float) $total),
            'expires_at' => Carbon::parse($response->json('data.expiresAt')),
            'stop_ids' => array_column($response->json('data.stops', []), 'stopId'),
        ];
    }

    /**
     * Pesan kurir memakai quotation yang masih berlaku (POST /v3/orders).
     *
     * @param  array{quotation_id: string, stop_ids: list<string>}  $quote
     * @param  array{name: string, phone: string, remarks?: string}  $recipient
     * @return array{order_id: string, status: string, share_link: ?string, fee: ?int}
     *
     * @throws LalamoveException
     */
    public function placeOrder(array $quote, array $recipient, string $reference): array
    {
        [$senderStopId, $recipientStopId] = $quote['stop_ids'] + [null, null];

        if (! is_string($senderStopId) || ! is_string($recipientStopId)) {
            throw new LalamoveException('Quotation Lalamove tidak punya stopId pengirim/penerima.');
        }

        $response = $this->request('POST', '/v3/orders', [
            'data' => [
                'quotationId' => $quote['quotation_id'],
                'sender' => [
                    'stopId' => $senderStopId,
                    'name' => (string) config('services.warehouse.contact_name'),
                    'phone' => self::toE164((string) config('services.warehouse.contact_phone')),
                ],
                'recipients' => [[
                    'stopId' => $recipientStopId,
                    'name' => $recipient['name'],
                    'phone' => self::toE164($recipient['phone']),
                    'remarks' => $recipient['remarks'] ?? '',
                ]],
                'isPODEnabled' => false,
                'metadata' => ['orderCode' => $reference],
            ],
        ]);

        $orderId = $response->json('data.orderId');

        if (! is_string($orderId) || $orderId === '') {
            throw new LalamoveException('Balasan order Lalamove tidak berisi orderId.');
        }

        $total = $response->json('data.priceBreakdown.total');

        return [
            'order_id' => $orderId,
            'status' => (string) $response->json('data.status', 'ASSIGNING_DRIVER'),
            'share_link' => $response->json('data.shareLink') ?: null,
            'fee' => is_numeric($total) ? (int) round((float) $total) : null,
        ];
    }

    /**
     * Data driver sebuah order (GET /v3/orders/{orderId}/drivers/{driverId}).
     *
     * Lalamove hanya memberikannya sejak driver ditugaskan; di luar itu dibalas 403.
     *
     * @return array{name: ?string, phone: ?string, plate: ?string}
     *
     * @throws LalamoveException
     */
    public function driver(string $orderId, string $driverId): array
    {
        $response = $this->request('GET', '/v3/orders/'.rawurlencode($orderId).'/drivers/'.rawurlencode($driverId));

        return [
            'name' => $response->json('data.name') ?: null,
            'phone' => $response->json('data.phone') ?: null,
            'plate' => $response->json('data.plateNumber') ?: null,
        ];
    }

    /**
     * Daftarkan URL webhook (PATCH /v3/webhook). Lalamove langsung mengetes URL
     * itu dan menolak bila tidak dibalas 200, jadi route-nya harus sudah online.
     *
     * @throws LalamoveException
     */
    public function setWebhookUrl(string $url): string
    {
        return (string) $this->request('PATCH', '/v3/webhook', ['data' => ['url' => $url]])->json('data.url');
    }

    /**
     * Cek tanda tangan webhook Lalamove.
     *
     * Sesuai "Tutorial on Lalamove Webhook" (April 2026): apiKey harus milik kita, dan
     * signature = HMAC-SHA256(secret, "{timestamp}\r\nPOST\r\n{path}\r\n\r\n{JSON data}"),
     * dengan JSON data = JSON.stringify(body.data) di sisi Lalamove.
     */
    public function hasValidWebhookSignature(string $rawBody, string $path): bool
    {
        $key = (string) config('services.lalamove.api_key');
        $secret = (string) config('services.lalamove.api_secret');
        $payload = json_decode($rawBody);

        if ($key === '' || $secret === '' || ! $payload instanceof \stdClass) {
            return false;
        }

        if (! is_string($payload->apiKey ?? null) || ! hash_equals($key, $payload->apiKey)
            || ! is_string($payload->signature ?? null) || ! isset($payload->timestamp, $payload->data)) {
            return false;
        }

        // Objek (bukan array asosiatif) supaya {} tetap {} dan urutan key tetap, mengikuti JSON.stringify.
        $data = json_encode($payload->data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS);
        $expected = hash_hmac('sha256', "{$payload->timestamp}\r\nPOST\r\n{$path}\r\n\r\n{$data}", $secret);

        return hash_equals($expected, strtolower($payload->signature));
    }

    /**
     * No. HP lokal (08xx) ke format internasional yang diminta Lalamove (+628xx).
     */
    public static function toE164(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return '+'.preg_replace('/^0/', '62', $digits);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     *
     * @throws LalamoveException
     */
    private function request(string $method, string $path, ?array $payload = null): Response
    {
        $key = (string) config('services.lalamove.api_key');
        $secret = (string) config('services.lalamove.api_secret');

        if ($key === '' || $secret === '') {
            throw new LalamoveException('LALAMOVE_API_KEY / LALAMOVE_API_SECRET belum diisi.');
        }

        $body = $payload === null ? '' : json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $timestamp = (string) (int) round(microtime(true) * 1000);
        $signature = hash_hmac('sha256', "{$timestamp}\r\n{$method}\r\n{$path}\r\n\r\n{$body}", $secret);

        try {
            $request = Http::withHeaders([
                'Authorization' => "hmac {$key}:{$timestamp}:{$signature}",
                'Market' => config('services.lalamove.market'),
                'Request-ID' => (string) Str::uuid(),
            ])->acceptJson()->timeout(15);

            $url = rtrim((string) config('services.lalamove.base_url'), '/').$path;

            $response = $body === ''
                ? $request->send($method, $url)
                : $request->withBody($body, 'application/json')->send($method, $url);
        } catch (ConnectionException $exception) {
            throw new LalamoveException('Lalamove tidak bisa dihubungi: '.$exception->getMessage(), previous: $exception);
        }

        if ($response->failed()) {
            // Hanya kode error yang dicatat; body mentah bisa memuat nama, no. HP, atau alamat pelanggan.
            $errorIds = array_values(array_filter(array_column((array) $response->json('errors', []), 'id'), 'is_string'));

            throw new LalamoveException(sprintf(
                'Lalamove menolak %s %s (HTTP %d): %s',
                $method,
                $path,
                $response->status(),
                $errorIds === [] ? 'tanpa kode error' : implode(', ', $errorIds),
            ), $errorIds);
        }

        return $response;
    }
}
