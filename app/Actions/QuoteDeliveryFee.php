<?php

namespace App\Actions;

use App\Services\DeliveryVehicle;
use App\Services\Lalamove;
use App\Services\LalamoveException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

/**
 * Menghitung ongkir Lalamove untuk pelanggan saat checkout (PRD C4, Alur 1 langkah 3, Aturan 11, 14).
 *
 * Kendaraan dipilih otomatis dari total berat. Quotation ini hanya untuk
 * menentukan ongkir yang ditagih; order Lalamove nanti selalu memakai quotation baru.
 */
class QuoteDeliveryFee
{
    public function __construct(private Lalamove $lalamove) {}

    /**
     * @return array{service_type: string, fee: int}
     *
     * @throws ValidationException
     */
    public function handle(float $totalKg, float $lat, float $lng, string $address): array
    {
        $serviceType = DeliveryVehicle::for($totalKg);

        if ($serviceType === null) {
            throw ValidationException::withMessages([
                'delivery' => sprintf(
                    'Total berat %s kg melebihi muatan kendaraan Lalamove terbesar (%s kg). Pilih ambil di tempat atau kurangi jumlah.',
                    Number::format($totalKg, maxPrecision: 2, locale: 'id'),
                    Number::format(DeliveryVehicle::maxKg(), locale: 'id'),
                ),
            ]);
        }

        try {
            $quote = $this->lalamove->quote($serviceType, $lat, $lng, $address);
        } catch (LalamoveException $exception) {
            Log::warning('Quotation Lalamove gagal saat checkout', [
                'service_type' => $serviceType,
                'lat' => $lat,
                'lng' => $lng,
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'delivery' => 'Ongkir belum bisa dihitung untuk lokasi ini. Pastikan titik di peta berada di area layanan Lalamove (Jabodetabek), atau pilih ambil di tempat.',
            ]);
        }

        return ['service_type' => $serviceType, 'fee' => $quote['fee']];
    }
}
