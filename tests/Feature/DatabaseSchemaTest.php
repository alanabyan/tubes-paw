<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockAlertStatus;
use App\Enums\UserRole;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_relations_and_enum_casts_work(): void
    {
        $order = Order::factory()->delivery()->create();
        OrderItem::factory()->for($order)->create();
        Payment::factory()->for($order)->create();
        Delivery::factory()->for($order)->create();

        $order->refresh()->load(['items.product', 'payments', 'delivery']);

        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertCount(1, $order->items);
        $this->assertCount(1, $order->payments);
        $this->assertNotNull($order->delivery);
        $this->assertSame($order->subtotal + $order->delivery_fee, $order->total);
    }

    public function test_same_product_cannot_appear_twice_in_one_order(): void
    {
        $item = OrderItem::factory()->create();

        $this->expectException(QueryException::class);

        OrderItem::factory()->create([
            'order_id' => $item->order_id,
            'product_id' => $item->product_id,
        ]);
    }

    public function test_order_can_have_only_one_delivery(): void
    {
        $delivery = Delivery::factory()->create();

        $this->expectException(QueryException::class);

        Delivery::factory()->create(['order_id' => $delivery->order_id]);
    }

    public function test_product_can_have_only_one_open_stock_alert(): void
    {
        $product = Product::factory()->create();
        StockAlert::factory()->for($product)->create(['status' => StockAlertStatus::Closed]);
        StockAlert::factory()->for($product)->create(['status' => StockAlertStatus::Open]);

        $this->expectException(QueryException::class);

        StockAlert::factory()->for($product)->create(['status' => StockAlertStatus::Open]);
    }

    public function test_restock_request_links_admin_requester_and_owner_approver(): void
    {
        $owner = User::factory()->owner()->create();
        $restock = RestockRequest::factory()->create(['approved_by' => $owner->id]);

        $this->assertSame(UserRole::Admin, $restock->requestedBy->role);
        $this->assertTrue($restock->approvedBy->isOwner());
        $this->assertTrue($restock->requestedBy->isAdmin());
    }

    public function test_stock_cannot_be_mass_assigned(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500]);

        $product->fill(['stock_kg' => 9999])->save();

        $this->assertEquals(500, $product->refresh()->stock_kg);
    }
}
