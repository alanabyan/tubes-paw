<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\DeliveryVehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeliveryQuoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.lalamove.api_key' => 'pk_test_key',
            'services.lalamove.api_secret' => 'sk_test_secret',
            'services.lalamove.base_url' => 'https://rest.sandbox.lalamove.com',
        ]);
    }

    public function test_quote_returns_fee_and_new_total(): void
    {
        $this->fakeQuotation('77600');
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 300]])
            ->postJson(route('checkout.quote'), $this->point())
            ->assertOk()
            ->assertExactJson([
                'fee' => 77600,
                'subtotal' => 30000000,
                'total' => 30077600,
                'vehicle' => 'Van (maks. 600 kg)',
            ]);

        Http::assertSent(fn ($request): bool => $request['data']['serviceType'] === 'VAN'
            && $request['data']['stops'][1]['address'] === 'Jl. Merdeka Utara No. 1, Jakarta');
    }

    public function test_quote_rounds_decimal_fee(): void
    {
        $this->fakeQuotation('77600.6');
        $product = Product::factory()->create(['price_per_kg' => 100000, 'stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->postJson(route('checkout.quote'), $this->point())
            ->assertOk()
            ->assertJsonPath('fee', 77601);
    }

    public function test_quote_with_empty_cart_is_rejected(): void
    {
        $this->postJson(route('checkout.quote'), $this->point())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Keranjang masih kosong.');

        Http::assertNothingSent();
    }

    public function test_quote_requires_point_in_indonesia(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->postJson(route('checkout.quote'), ['dropoff_lat' => '51.5', 'dropoff_lng' => '-0.12'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dropoff_lat', 'dropoff_lng']);

        Http::assertNothingSent();
    }

    public function test_quote_reports_lalamove_failure(): void
    {
        Http::fake(['rest.sandbox.lalamove.com/*' => Http::response(['errors' => [['id' => 'ERR_OUT_OF_SERVICE_AREA']]], 422)]);
        $product = Product::factory()->create(['stock_kg' => 500, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 50]])
            ->postJson(route('checkout.quote'), $this->point())
            ->assertUnprocessable()
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'Ongkir belum bisa dihitung'));
    }

    public function test_quote_reports_order_over_largest_vehicle(): void
    {
        $product = Product::factory()->create(['stock_kg' => 9000, 'min_order_kg' => 50]);

        $this->withSession(['cart' => [$product->id => 8001]])
            ->postJson(route('checkout.quote'), $this->point())
            ->assertUnprocessable()
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'melebihi muatan'));

        Http::assertNothingSent();
    }

    public function test_quote_is_rate_limited(): void
    {
        foreach (range(1, 20) as $attempt) {
            $this->postJson(route('checkout.quote'), $this->point())->assertUnprocessable();
        }

        $this->postJson(route('checkout.quote'), $this->point())->assertTooManyRequests();
    }

    public function test_smallest_fitting_vehicle_is_chosen(): void
    {
        $this->assertSame('MPV', DeliveryVehicle::for(50));
        $this->assertSame('MPV', DeliveryVehicle::for(200));
        $this->assertSame('VAN', DeliveryVehicle::for(200.5));
        $this->assertSame('TRUCK330', DeliveryVehicle::for(1000));
        $this->assertSame('FUSO_BOX', DeliveryVehicle::for(8000));
        $this->assertNull(DeliveryVehicle::for(8001));
        $this->assertSame(8000, DeliveryVehicle::maxKg());
    }

    private function fakeQuotation(string $total): void
    {
        Http::fake([
            'rest.sandbox.lalamove.com/v3/quotations' => Http::response([
                'data' => [
                    'quotationId' => '3412345678901234567',
                    'expiresAt' => '2026-12-14T03:10:00.00Z',
                    'stops' => [['stopId' => '1001'], ['stopId' => '1002']],
                    'priceBreakdown' => ['total' => $total, 'currency' => 'IDR'],
                ],
            ], 201),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function point(): array
    {
        return [
            'dropoff_lat' => '-6.1753924',
            'dropoff_lng' => '106.8271528',
            'dropoff_address' => 'Jl. Merdeka Utara No. 1, Jakarta',
        ];
    }
}
