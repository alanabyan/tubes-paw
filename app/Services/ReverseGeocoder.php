<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Mengubah titik di peta menjadi alamat yang bisa dibaca (reverse geocoding).
 *
 * Memakai Nominatim dari OpenStreetMap, sumber yang sama dengan peta checkout.
 * Kebijakan Nominatim meminta User-Agent yang jelas dan paling banyak satu
 * permintaan per detik, jadi panggilan lewat server ini dan hasilnya di-cache.
 */
class ReverseGeocoder
{
    /**
     * Bagian alamat Nominatim, dari yang paling kecil ke yang paling luas.
     * Dalam tiap grup diambil kunci pertama yang ada.
     *
     * @var list<list<string>>
     */
    private const ADDRESS_PARTS = [
        ['neighbourhood', 'hamlet', 'quarter'],
        ['village', 'suburb'],
        ['city_district', 'district'],
        ['city', 'town', 'municipality', 'county', 'regency'],
        ['state'],
    ];

    /**
     * Alamat untuk titik ini, atau null bila Nominatim tidak bisa menjawab.
     */
    public function address(float $lat, float $lng): ?string
    {
        $cacheKey = sprintf('reverse-geocode:%.5f,%.5f', $lat, $lng);
        $cached = Cache::get($cacheKey);

        if (is_string($cached)) {
            return $cached;
        }

        $address = $this->lookup($lat, $lng);

        if ($address !== null) {
            Cache::put($cacheKey, $address, now()->addDays(30));
        }

        return $address;
    }

    private function lookup(float $lat, float $lng): ?string
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => config('app.name').' checkout ('.config('app.url').')',
            ])->acceptJson()->timeout(8)->get(rtrim(config('services.nominatim.base_url'), '/').'/reverse', [
                'format' => 'jsonv2',
                'lat' => $lat,
                'lon' => $lng,
                'zoom' => 18,
                'addressdetails' => 1,
                'accept-language' => 'id',
            ]);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->failed() || $response->json('error') !== null) {
            return null;
        }

        return self::format($response->json('address') ?? [], (string) $response->json('display_name', ''));
    }

    /**
     * Susun alamat gaya Indonesia: "Jalan No. X, kelurahan, kecamatan, kota, provinsi kode pos".
     *
     * @param  array<string, string>  $parts
     */
    public static function format(array $parts, string $displayName = ''): ?string
    {
        $segments = [];

        if (filled($parts['road'] ?? null)) {
            $segments[] = trim($parts['road'].' '.(filled($parts['house_number'] ?? null) ? 'No. '.$parts['house_number'] : ''));
        }

        foreach (self::ADDRESS_PARTS as $keys) {
            foreach ($keys as $key) {
                if (filled($parts[$key] ?? null)) {
                    $segments[] = $parts[$key];

                    break;
                }
            }
        }

        $segments = array_values(array_unique($segments));

        if (filled($parts['postcode'] ?? null) && $segments !== []) {
            $segments[array_key_last($segments)] .= ' '.$parts['postcode'];
        }

        if (count($segments) >= 2) {
            return implode(', ', $segments);
        }

        $fallback = trim((string) preg_replace('/,\s*Indonesia$/u', '', $displayName));

        return $fallback !== '' ? $fallback : null;
    }
}
