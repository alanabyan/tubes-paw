<?php

namespace Tests\Feature\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\DeliveryType;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_only_admin_can_open_orders(): void
    {
        $order = $this->pickupOrder(OrderStatus::Paid);

        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.orders.ready', $order))->assertForbidden();
    }

    public function test_order_list_shows_orders_newest_first(): void
    {
        $older = $this->pickupOrder(OrderStatus::Paid, ['code' => 'FK-261201-AAAAA', 'customer_name' => 'Budi Santoso']);
        OrderItem::factory()->for($older)->create(['qty_kg' => 120]);
        $newer = $this->pickupOrder(OrderStatus::PendingPayment, ['code' => 'FK-261214-BBBBB', 'customer_name' => 'Sari Dewi']);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSeeInOrder(['FK-261214-BBBBB', 'FK-261201-AAAAA'])
            ->assertSee('Budi Santoso')
            ->assertSee('120 kg')
            ->assertSee(route('admin.orders.show', 'FK-261201-AAAAA'));
    }

    public function test_order_list_can_be_filtered_and_searched(): void
    {
        $this->pickupOrder(OrderStatus::Paid, ['code' => 'FK-261214-PAID1', 'customer_name' => 'Budi Santoso', 'phone' => '081111111111']);
        $this->pickupOrder(OrderStatus::PendingPayment, ['code' => 'FK-261214-WAIT1', 'customer_name' => 'Sari Dewi']);
        Order::factory()->paid()->delivery()->create(['code' => 'FK-261214-SHIP1']);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.index', ['status' => 'paid', 'tipe' => 'pickup']))
            ->assertSee('FK-261214-PAID1')
            ->assertDontSee('FK-261214-WAIT1')
            ->assertDontSee('FK-261214-SHIP1');

        $this->get(route('admin.orders.index', ['q' => 'budi']))
            ->assertSee('FK-261214-PAID1')
            ->assertDontSee('FK-261214-WAIT1');

        $this->get(route('admin.orders.index', ['q' => '08111']))->assertSee('FK-261214-PAID1');
        $this->get(route('admin.orders.index', ['q' => 'wait1']))->assertSee('FK-261214-WAIT1');

        $this->get(route('admin.orders.index', ['status' => 'bukan-status']))
            ->assertOk()
            ->assertSee('FK-261214-WAIT1');
    }

    public function test_each_order_belongs_to_exactly_one_tab_next_to_all(): void
    {
        $this->pickupOrder(OrderStatus::Paid, ['code' => 'FK-LUNAS']);
        $this->pickupOrder(OrderStatus::NeedsRefund, ['code' => 'FK-REFUND']);
        $this->courierOrder('FK-KURIRBATAL', DeliveryStatus::Canceled);
        $this->courierOrder('FK-DIKIRIM', DeliveryStatus::OnGoing);
        $this->pickupOrder(OrderStatus::PendingPayment, ['code' => 'FK-TUNGGU', 'expires_at' => now()->addHour()]);
        $this->pickupOrder(OrderStatus::PendingPayment, ['code' => 'FK-LEWAT', 'expires_at' => now()->subMinute()]);
        $this->pickupOrder(OrderStatus::Expired, ['code' => 'FK-KEDALUWARSA']);
        $this->pickupOrder(OrderStatus::Failed, ['code' => 'FK-GAGAL']);
        $this->pickupOrder(OrderStatus::ReadyForPickup, ['code' => 'FK-SIAP']);
        $this->pickupOrder(OrderStatus::PickedUp, ['code' => 'FK-DIAMBIL']);
        $this->pickupOrder(OrderStatus::Refunded, ['code' => 'FK-KEMBALI']);
        $this->courierOrder('FK-SAMPAI', DeliveryStatus::Completed, OrderStatus::Delivered);

        $expected = [
            'perlu-dikerjakan' => ['FK-KURIRBATAL', 'FK-REFUND', 'FK-LUNAS'],
            'menunggu-pembayaran' => ['FK-TUNGGU'],
            'siap-diambil' => ['FK-SIAP'],
            'sedang-dikirim' => ['FK-DIKIRIM'],
            'selesai' => ['FK-SAMPAI', 'FK-KEMBALI', 'FK-DIAMBIL'],
            'batal' => ['FK-GAGAL', 'FK-KEDALUWARSA', 'FK-LEWAT'],
        ];

        foreach ($expected as $tab => $codes) {
            $response = $this->actingAs($this->admin)->get(route('admin.orders.index', ['tab' => $tab]))->assertOk();
            $this->assertSame($codes, $response->viewData('orders')->pluck('code')->all(), $tab);
        }

        $response = $this->get(route('admin.orders.index', ['tab' => 'bukan-tab']))->assertOk();
        $this->assertCount(12, $response->viewData('orders'));
        $this->assertSame(
            ['perlu-dikerjakan' => 3, 'menunggu-pembayaran' => 1, 'siap-diambil' => 1, 'sedang-dikirim' => 1],
            $response->viewData('tabCounts'),
        );
    }

    public function test_order_list_only_shows_an_action_where_the_admin_has_work(): void
    {
        $this->pickupOrder(OrderStatus::PickedUp, ['customer_name' => 'Budi Santoso']);
        $this->courierOrder('FK-DIKIRIM', DeliveryStatus::OnGoing);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.index'))
            ->assertDontSee('Siapkan barang')
            ->assertDontSee('Pesan ulang kurir');

        $this->pickupOrder(OrderStatus::Paid);
        $this->courierOrder('FK-KURIRBATAL', DeliveryStatus::Rejected);

        $this->get(route('admin.orders.index'))
            ->assertSee('Siapkan barang')
            ->assertSeeInOrder(['Kurir ditolak', 'Pesan ulang kurir']);
    }

    public function test_tab_keeps_the_search_and_filter(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.orders.index', ['tab' => 'selesai', 'tipe' => 'pickup', 'q' => 'budi']))
            ->assertSee(route('admin.orders.index', ['tab' => 'batal', 'tipe' => 'pickup', 'q' => 'budi']))
            ->assertSee('<input type="hidden" name="tab" value="selesai">', false)
            ->assertSee('Tidak ada pesanan yang cocok.')
            ->assertSee('Hapus filter');
    }

    public function test_order_detail_shows_the_current_step(): void
    {
        $order = $this->pickupOrder(OrderStatus::Paid);
        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertSeeInOrder(['Pesanan dibuat', 'Lunas', 'aria-current="step"', 'Siapkan barang', 'Langkah sekarang', 'Diambil pelanggan'], false);

        $failed = $this->courierOrder('FK-KURIRBATAL', DeliveryStatus::Canceled);
        $this->get(route('admin.orders.show', $failed))
            ->assertSeeInOrder(['Lunas', 'aria-current="step"', 'Pesan ulang kurir', 'Langkah sekarang', 'Sampai di pelanggan'], false);

        $expired = $this->pickupOrder(OrderStatus::Expired);
        $this->get(route('admin.orders.show', $expired))
            ->assertDontSee('Langkah sekarang')
            ->assertSee('Batas bayar lewat');
    }

    public function test_order_detail_shows_customer_items_and_delivery(): void
    {
        $order = Order::factory()->paid()->delivery(77600)->create(['code' => 'FK-261214-SHIP1', 'customer_name' => 'Budi Santoso']);
        OrderItem::factory()->for($order)->create(['qty_kg' => 60]);
        Delivery::factory()->for($order)->create([
            'dropoff_address' => 'Jl. Merdeka Utara No. 1, Jakarta',
            'dropoff_lat' => -6.1753924,
            'dropoff_lng' => 106.8271528,
            'service_type' => 'MPV',
            'status' => DeliveryStatus::NotBooked,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('FK-261214-SHIP1')
            ->assertSee('Budi Santoso')
            ->assertSee('60 kg')
            ->assertSee('Jl. Merdeka Utara No. 1, Jakarta')
            ->assertSee('-6.1753924, 106.8271528')
            ->assertSee('Mobil MPV')
            ->assertSee('77.600')
            ->assertSee('Belum dipesan')
            ->assertSee('data-order-action="courier"', false);
    }

    public function test_unknown_order_returns_404(): void
    {
        $this->actingAs($this->admin)->get(route('admin.orders.show', 'FK-000000-XXXXX'))->assertNotFound();
    }

    public function test_admin_can_mark_paid_pickup_order_ready(): void
    {
        $order = $this->pickupOrder(OrderStatus::Paid);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertSee('data-order-action="ready"', false);

        $this->patch(route('admin.orders.ready', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status');

        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->status);
    }

    public function test_only_paid_pickup_orders_can_be_marked_ready(): void
    {
        $pending = $this->pickupOrder(OrderStatus::PendingPayment);
        $delivery = Order::factory()->paid()->delivery()->create();
        $alreadyReady = $this->pickupOrder(OrderStatus::ReadyForPickup);

        foreach ([$pending, $delivery, $alreadyReady] as $order) {
            $this->actingAs($this->admin)
                ->from(route('admin.orders.show', $order))
                ->patch(route('admin.orders.ready', $order))
                ->assertSessionHasErrors('order');
        }

        $this->assertSame(OrderStatus::PendingPayment, $pending->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $delivery->fresh()->status);
    }

    public function test_admin_can_hand_over_order_after_matching_code_and_name(): void
    {
        Carbon::setTestNow('2026-12-15 09:30:00');
        $order = $this->pickupOrder(OrderStatus::ReadyForPickup, ['code' => 'FK-261214-ABCDE', 'customer_name' => 'Budi Santoso']);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertSee('data-order-action="picked-up"', false);

        $this->patch(route('admin.orders.picked-up', $order), ['code' => ' fk-261214-abcde ', 'contact' => 'budi   SANTOSO'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::PickedUp, $order->status);
        $this->assertTrue($order->picked_up_at->equalTo(now()));
        $this->assertSame($this->admin->id, $order->handled_by);

        $this->get(route('admin.orders.show', $order))
            ->assertSee('Diserahkan 15 Desember 2026, 09.30 WIB oleh '.$this->admin->name);
    }

    public function test_pickup_can_be_matched_by_phone(): void
    {
        $order = $this->pickupOrder(OrderStatus::ReadyForPickup, ['code' => 'FK-261214-ABCDE', 'phone' => '081234567890']);

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.picked-up', $order), ['code' => 'FK-261214-ABCDE', 'contact' => '+62 812-3456-7890'])
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::PickedUp, $order->fresh()->status);
    }

    public function test_pickup_is_rejected_when_code_or_contact_does_not_match(): void
    {
        $order = $this->pickupOrder(OrderStatus::ReadyForPickup, ['code' => 'FK-261214-ABCDE', 'customer_name' => 'Budi Santoso', 'phone' => '081234567890']);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.picked-up', $order), ['code' => 'FK-261214-XXXXX', 'contact' => 'Budi Santoso'])
            ->assertSessionHasErrors('code');

        $this->patch(route('admin.orders.picked-up', $order), ['code' => 'FK-261214-ABCDE', 'contact' => 'Budi'])
            ->assertSessionHasErrors('contact');

        $this->patch(route('admin.orders.picked-up', $order), ['code' => '', 'contact' => ''])
            ->assertSessionHasErrors(['code', 'contact']);

        $order->refresh();
        $this->assertSame(OrderStatus::ReadyForPickup, $order->status);
        $this->assertNull($order->picked_up_at);
        $this->assertNull($order->handled_by);
    }

    public function test_pickup_cannot_skip_ready_status(): void
    {
        $order = $this->pickupOrder(OrderStatus::Paid, ['code' => 'FK-261214-ABCDE', 'customer_name' => 'Budi Santoso']);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.picked-up', $order), ['code' => 'FK-261214-ABCDE', 'contact' => 'Budi Santoso'])
            ->assertSessionHasErrors('order');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_customer_sees_ready_status_with_warehouse_address(): void
    {
        config(['services.warehouse.address' => 'Jl. Gudang Kopi No. 9, Jakarta']);
        $order = $this->pickupOrder(OrderStatus::Paid);

        $this->actingAs($this->admin)->patch(route('admin.orders.ready', $order));

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertSee('Pesanan siap diambil.')
            ->assertSee('Jl. Gudang Kopi No. 9, Jakarta');
    }

    public function test_dashboard_counts_orders_waiting_for_action(): void
    {
        $this->pickupOrder(OrderStatus::Paid);
        $this->pickupOrder(OrderStatus::Paid);
        $this->pickupOrder(OrderStatus::ReadyForPickup);
        $this->pickupOrder(OrderStatus::PendingPayment);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('2 pesanan perlu dikerjakan')
            ->assertSeeInOrder(['Siapkan untuk diambil', '>2<', 'Menunggu diambil pelanggan', '>1<'], false)
            ->assertDontSee('Pesan kurir');
    }

    public function test_admin_can_record_a_refund_and_the_order_leaves_the_dashboard(): void
    {
        $order = $this->pickupOrder(OrderStatus::NeedsRefund);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertSee('data-order-action="refund"', false)
            ->assertSee(route('admin.orders.refunded', $order));

        $this->patch(route('admin.orders.refunded', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status');

        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertTrue($order->fresh()->handledBy->is($this->admin));
        $this->get(route('admin.orders.show', $order))->assertSee('Dana dikembalikan')->assertDontSee('data-order-action', false);
        $this->get(route('admin.dashboard'))->assertSee('Semua pesanan sudah dikerjakan');

        $this->withSession(['orders.accessible' => [$order->code]])
            ->get(route('orders.show', $order->code))
            ->assertOk()
            ->assertSee('Dana untuk pesanan ini sudah kami kembalikan.');
    }

    public function test_only_orders_needing_a_refund_can_be_marked_refunded(): void
    {
        $order = $this->pickupOrder(OrderStatus::Paid);

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.refunded', $order))
            ->assertSessionHasErrors('order');
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);

        $refund = $this->pickupOrder(OrderStatus::NeedsRefund);
        $this->actingAs(User::factory()->owner()->create())
            ->patch(route('admin.orders.refunded', $refund))
            ->assertForbidden();
        $this->assertSame(OrderStatus::NeedsRefund, $refund->fresh()->status);
    }

    public function test_dashboard_lists_orders_whose_courier_failed(): void
    {
        $failed = Order::factory()->delivery()->create(['status' => OrderStatus::Shipping, 'customer_name' => 'Budi Santoso']);
        Delivery::factory()->for($failed)->create(['status' => DeliveryStatus::Canceled]);
        $running = Order::factory()->delivery()->create(['status' => OrderStatus::Shipping, 'customer_name' => 'Sari Dewi']);
        Delivery::factory()->for($running)->create(['status' => DeliveryStatus::OnGoing]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSee('1 pesanan perlu dikerjakan')
            ->assertSeeInOrder(['Kurir batal, pesan ulang', 'Budi Santoso', 'Kurir dibatalkan', 'Pesan ulang kurir'])
            ->assertSee('data-work-count="admin.orders.index">1<', false)
            ->assertDontSee('Sari Dewi');
    }

    private function courierOrder(string $code, DeliveryStatus $courier, OrderStatus $status = OrderStatus::Shipping): Order
    {
        $order = Order::factory()->delivery()->create(['code' => $code, 'status' => $status]);
        Delivery::factory()->for($order)->create(['status' => $courier]);

        return $order;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pickupOrder(OrderStatus $status, array $attributes = []): Order
    {
        return Order::factory()->create([
            'delivery_type' => DeliveryType::Pickup,
            'status' => $status,
            ...$attributes,
        ]);
    }
}
