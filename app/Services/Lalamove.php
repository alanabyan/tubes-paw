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
            throw new LalamoveException(sprintf(
                'Lalamove menolak %s %s (HTTP %d): %s',
                $method,
                $path,
                $response->status(),
                Str::limit($response->body(), 300),
            ));
        }

        return $response;
    }
}
