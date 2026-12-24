<?php

namespace Tests\Feature;

use App\Actions\ApplyStockMovement;
use App\Actions\HandleMidtransNotification;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockAlertStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Notifications\OrderNeedsRefundNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StockAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_dropping_to_minimum_opens_alert_and_notifies_admins_only(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);

        $this->applyMovement($product, -100);

        $alert = StockAlert::sole();
        $this->assertSame(StockAlertStatus::Open, $alert->status);
        $this->assertEquals(200, $alert->stock_kg);
        $this->assertEquals(200, $alert->min_stock_kg);

        Notification::assertSentTo($admin, LowStockNotification::class, fn ($notification): bool => $notification->alert->is($alert));
        Notification::assertNotSentTo($owner, LowStockNotification::class);
    }

    public function test_stock_above_minimum_does_not_open_alert(): void
    {
        Notification::fake();
        User::factory()->create();
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);

        $this->applyMovement($product, -99);

        $this->assertDatabaseCount('stock_alerts', 0);
        Notification::assertNothingSent();
    }

    public function test_further_decrease_updates_existing_alert_without_new_notification(): void
    {
        Notification::fake();
        User::factory()->create();
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);

        $this->applyMovement($product, -150);
        $this->applyMovement($product, -50);

        $alert = StockAlert::sole();
        $this->assertEquals(100, $alert->stock_kg);
        Notification::assertCount(1);
    }

    public function test_restock_above_minimum_closes_alert(): void
    {
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);
        $this->applyMovement($product, -150);

        $this->applyMovement($product, 500, StockMovementType::Restock);

        $this->assertSame(StockAlertStatus::Closed, StockAlert::sole()->status);
    }

    public function test_new_alert_opens_again_after_previous_was_closed(): void
    {
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);
        $this->applyMovement($product, -150);
        $this->applyMovement($product, 500, StockMovementType::Restock);

        $this->applyMovement($product, -500);

        $this->assertSame(1, StockAlert::query()->where('status', StockAlertStatus::Open)->count());
        $this->assertSame(1, StockAlert::query()->where('status', StockAlertStatus::Closed)->count());
    }

    public function test_raising_minimum_stock_on_product_edit_opens_alert(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 100, 'price_per_kg' => 100000]);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'type' => $product->type->value,
            'origin' => $product->origin,
            'price_per_kg' => 100000,
            'min_order_kg' => 50,
            'min_stock_kg' => 400,
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(StockAlertStatus::Open, StockAlert::sole()->status);
        $this->assertSame(1, $admin->unreadNotifications()->count());
    }

    public function test_paid_order_that_drops_stock_below_minimum_opens_alert(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);
        $order = Order::factory()->create(['status' => OrderStatus::PendingPayment, 'subtotal' => 15000000, 'delivery_fee' => 0, 'total' => 15000000, 'expires_at' => now()->addHours(12)]);
        OrderItem::factory()->for($order)->for($product)->create(['qty_kg' => 150, 'price_per_kg' => 100000, 'subtotal' => 15000000]);
        $payment = Payment::factory()->for($order)->create(['midtrans_order_id' => $order->code.'-1', 'status' => PaymentStatus::Pending]);

        app(HandleMidtransNotification::class)->handle([
            'order_id' => $payment->midtrans_order_id,
            'transaction_status' => 'settlement',
            'gross_amount' => '15000000.00',
        ]);

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(StockAlertStatus::Open, StockAlert::sole()->status);
        $this->assertSame(1, $admin->unreadNotifications()->count());
    }

    public function test_order_needing_refund_notifies_admins(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['stock_kg' => 100]);
        $order = Order::factory()->create(['status' => OrderStatus::PendingPayment, 'subtotal' => 15000000, 'delivery_fee' => 0, 'total' => 15000000, 'expires_at' => now()->addHours(12)]);
        OrderItem::factory()->for($order)->for($product)->create(['qty_kg' => 150, 'price_per_kg' => 100000, 'subtotal' => 15000000]);
        $payment = Payment::factory()->for($order)->create(['midtrans_order_id' => $order->code.'-1', 'status' => PaymentStatus::Pending]);

        app(HandleMidtransNotification::class)->handle([
            'order_id' => $payment->midtrans_order_id,
            'transaction_status' => 'settlement',
            'gross_amount' => '15000000.00',
        ]);

        $notification = $admin->notifications()->sole();
        $this->assertSame(OrderNeedsRefundNotification::class, $notification->type);
        $this->assertStringContainsString($order->code, $notification->data['title']);
        $this->assertSame('danger', $notification->data['level']);
    }

    public function test_admin_dashboard_lists_open_alerts(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Arabika Flores Bajawa', 'stock_kg' => 300, 'min_stock_kg' => 200]);
        $this->applyMovement($product, -180);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['data-low-stock-alerts', 'Stok menipis', 'Arabika Flores Bajawa', '120 kg', 'batas 200 kg'], false);
    }

    public function test_admin_dashboard_hides_alert_box_when_all_stock_is_fine(): void
    {
        $admin = User::factory()->create();
        Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('data-low-stock-alerts', false);
    }

    private function applyMovement(Product $product, int $qtyKg, StockMovementType $type = StockMovementType::Sale): void
    {
        app(ApplyStockMovement::class)->handle($product, $qtyKg, $type);
    }
}
