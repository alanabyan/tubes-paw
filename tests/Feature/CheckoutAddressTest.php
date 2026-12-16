<?php

namespace Tests\Feature;

use App\Services\ReverseGeocoder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutAddressTest extends TestCase
{
    public function test_map_point_is_turned_into_an_indonesian_address(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'Jalan Medan Merdeka Utara, Gambir, Jakarta Pusat, Daerah Khusus Ibukota Jakarta, 10110, Indonesia',
                'address' => [
                    'road' => 'Jalan Medan Merdeka Utara',
                    'house_number' => '3',
                    'suburb' => 'Gambir',
                    'city_district' => 'Gambir',
                    'city' => 'Jakarta Pusat',
                    'state' => 'Daerah Khusus Ibukota Jakarta',
                    'postcode' => '10110',
                ],
            ]),
        ]);

        $this->postJson(route('checkout.address'), ['dropoff_lat' => -6.1754, 'dropoff_lng' => 106.8272])
            ->assertOk()
            ->assertExactJson(['address' => 'Jalan Medan Merdeka Utara No. 3, Gambir, Jakarta Pusat, Daerah Khusus Ibukota Jakarta 10110']);

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://nominatim.openstreetmap.org/reverse')
            && $request['lat'] == -6.1754
            && $request['lon'] == 106.8272
            && $request['accept-language'] === 'id'
            && $request->hasHeader('User-Agent'));
    }

    public function test_same_point_is_served_from_cache(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'address' => ['road' => 'Jalan Braga', 'city' => 'Bandung', 'state' => 'Jawa Barat'],
            ]),
        ]);

        $point = ['dropoff_lat' => -6.9175, 'dropoff_lng' => 107.6091];

        $this->postJson(route('checkout.address'), $point)->assertOk();
        $this->postJson(route('checkout.address'), $point)->assertOk()->assertJson(['address' => 'Jalan Braga, Bandung, Jawa Barat']);

        Http::assertSentCount(1);
    }

    public function test_unknown_point_returns_a_message_to_fill_the_address_manually(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response(['error' => 'Unable to geocode']),
        ]);

        $this->postJson(route('checkout.address'), ['dropoff_lat' => -6.2, 'dropoff_lng' => 106.8])
            ->assertStatus(502)
            ->assertJson(['message' => 'Alamat untuk titik ini belum bisa ditemukan. Isi alamat secara manual.']);
    }

    public function test_point_outside_indonesia_is_rejected_without_calling_nominatim(): void
    {
        Http::fake();

        $this->postJson(route('checkout.address'), ['dropoff_lat' => 51.5, 'dropoff_lng' => -0.12])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dropoff_lat', 'dropoff_lng']);

        Http::assertNothingSent();
    }

    public function test_format_falls_back_to_display_name_when_parts_are_too_few(): void
    {
        $this->assertSame(
            'Kebun Kopi, Kabupaten Garut, Jawa Barat',
            ReverseGeocoder::format(['state' => 'Jawa Barat'], 'Kebun Kopi, Kabupaten Garut, Jawa Barat, Indonesia'),
        );
        $this->assertNull(ReverseGeocoder::format([], ''));
    }
}
