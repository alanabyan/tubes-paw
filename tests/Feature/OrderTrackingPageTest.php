<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTrackingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.warehouse.lat' => -6.2000000, 'services.warehouse.lng' => 106.8000000]);
    }

    public function test_tracking_page_requires_verification(): void
    {
        $delivery = $this->bookedDelivery();

        $this->get(route('orders.tracking', $delivery->order->code))
            ->assertRedirect(route('orders.track', ['kode' => $delivery->order->code]));
    }

    public function test_order_without_booked_courier_goes_back_to_order_page(): void
    {
        $order = Order::factory()->paid()->delivery()->create();
        Delivery::factory()->for($order)->create();

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.tracking', $order->code))
            ->assertRedirect(route('orders.show', $order->code));
    }

    public function test_shipping_order_shows_driver_latest_position_and_events_newest_first(): void
    {
        $delivery = $this->bookedDelivery([
            'status' => DeliveryStatus::PickedUp,
            'driver_name' => 'Budi Santoso',
            'driver_phone' => '081200000000',
            'plate' => 'B 1234 XYZ',
            'share_link' => 'https://share.sandbox.lalamove.com?ID=1',
        ]);
        $delivery->trackingLogs()->createMany([
            ['status' => 'ASSIGNING_DRIVER', 'logged_at' => '2026-12-15 13:30:00', 'raw_payload' => []],
            ['status' => 'DRIVER_ASSIGNED', 'logged_at' => '2026-12-15 13:32:00', 'raw_payload' => ['data' => ['driver' => ['name' => 'Budi Santoso', 'photo' => 'https://cdn.lalamove.com/driver/budi.jpg']]]],
            ['status' => 'PICKED_UP', 'logged_at' => '2026-12-15 13:40:00', 'lat' => -6.2050000, 'lng' => 106.8100000, 'raw_payload' => []],
        ]);

        $this->withSession(['orders.accessible' => [$delivery->order->code]])
            ->get(route('orders.tracking', $delivery->order->code))
            ->assertOk()
            ->assertSee('Kopi pilihanmu sedang dalam perjalanan bersama Lalamove.')
            ->assertSee('data-driver-lat="-6.2050000"', false)
            ->assertSee('data-auto-refresh', false)
            ->assertSee('Posisi diperbarui pukul 13.40')
            ->assertSeeInOrder(['Paket dijemput oleh kurir', 'Driver ditemukan', 'Driver Budi Santoso akan menjemput paket.', 'Kurir Lalamove dipesan'])
            ->assertSee('https://cdn.lalamove.com/driver/budi.jpg')
            ->assertSee('href="tel:081200000000"', false)
            ->assertSee('Plat B 1234 XYZ')
            ->assertSee('Paket sudah dijemput pukul 13.40')
            ->assertSee('https://share.sandbox.lalamove.com?ID=1')
            ->assertSee($delivery->order->items->first()->product->name);
    }

    public function test_distance_from_driver_to_dropoff_is_shown(): void
    {
        $delivery = $this->bookedDelivery(['status' => DeliveryStatus::PickedUp, 'dropoff_lat' => -6.2000000, 'dropoff_lng' => 106.8200000]);
        $delivery->trackingLogs()->create(['status' => 'PICKED_UP', 'logged_at' => now(), 'lat' => -6.2000000, 'lng' => 106.8000000, 'raw_payload' => []]);

        $this->withSession(['orders.accessible' => [$delivery->order->code]])
            ->get(route('orders.tracking', $delivery->order->code))
            ->assertSee('Sekitar 2,2 km dari alamat tujuan');
    }

    public function test_delivered_order_shows_arrival_time_and_stops_refreshing(): void
    {
        $delivery = $this->bookedDelivery(['status' => DeliveryStatus::Completed], OrderStatus::Delivered);
        $delivery->trackingLogs()->create(['status' => 'COMPLETED', 'logged_at' => '2026-12-15 14:25:00', 'raw_payload' => []]);

        $this->withSession(['orders.accessible' => [$delivery->order->code]])
            ->get(route('orders.tracking', $delivery->order->code))
            ->assertOk()
            ->assertSee('Paket sudah sampai di alamat tujuan')
            ->assertSee('Tiba pukul 14.25')
            ->assertSee('class="badge badge--gold"', false)
            ->assertDontSee('data-auto-refresh', false);
    }

    public function test_driver_photo_must_be_https(): void
    {
        $delivery = $this->bookedDelivery(['driver_name' => 'Budi Santoso']);
        $delivery->trackingLogs()->create(['status' => 'DRIVER_ASSIGNED', 'logged_at' => now(), 'raw_payload' => ['data' => ['driver' => ['photo' => 'javascript:alert(1)']]]]);

        $this->withSession(['orders.accessible' => [$delivery->order->code]])
            ->get(route('orders.tracking', $delivery->order->code))
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false)
            ->assertSee('track-driver__photo--initials', false);
    }

    public function test_order_page_links_to_tracking_page_once_courier_is_booked(): void
    {
        $delivery = $this->bookedDelivery();

        $this->withSession(['orders.accessible' => [$delivery->order->code]])
            ->get(route('orders.show', $delivery->order->code))
            ->assertSee('href="'.route('orders.tracking', $delivery->order->code).'"', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function bookedDelivery(array $attributes = [], OrderStatus $status = OrderStatus::Shipping): Delivery
    {
        $order = Order::factory()->delivery(77600)->create(['status' => $status]);
        OrderItem::factory()->for($order)->create();

        return Delivery::factory()->for($order)->create([
            'service_type' => 'MPV',
            'lalamove_order_id' => 'LLM-1',
            'status' => DeliveryStatus::AssigningDriver,
            ...$attributes,
        ]);
    }
}
