<?php

namespace Tests\Feature;

use App\Enums\StockAlertStatus;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bell_shows_unread_count_in_panel(): void
    {
        $admin = User::factory()->create();
        $this->notifyLowStock($admin, 'Robusta Dampit');
        $this->notifyLowStock($admin, 'Arabika Gayo');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-notification-bell', false)
            ->assertSeeInOrder(['data-unread-count', '2'], false)
            ->assertSee('Stok Robusta Dampit menipis');
    }

    public function test_bell_has_no_badge_when_everything_is_read(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertSee('Belum ada notifikasi.')
            ->assertDontSee('data-unread-count', false);
    }

    public function test_owner_panel_also_has_bell(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('data-notification-bell', false);
    }

    public function test_opening_notification_marks_it_read_and_redirects_to_target(): void
    {
        $admin = User::factory()->create();
        $product = $this->notifyLowStock($admin, 'Robusta Dampit');
        $notification = $admin->notifications()->sole();

        $this->actingAs($admin)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_open_someone_elses_notification(): void
    {
        $admin = User::factory()->create();
        $otherAdmin = User::factory()->create();
        $this->notifyLowStock($otherAdmin, 'Robusta Dampit');

        $this->actingAs($admin)
            ->post(route('notifications.open', $otherAdmin->notifications()->sole()->id))
            ->assertNotFound();

        $this->assertNull($otherAdmin->notifications()->sole()->read_at);
    }

    public function test_mark_all_as_read(): void
    {
        $admin = User::factory()->create();
        $this->notifyLowStock($admin, 'Robusta Dampit');
        $this->notifyLowStock($admin, 'Arabika Gayo');

        $this->actingAs($admin)
            ->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_notification_page_lists_notifications(): void
    {
        $admin = User::factory()->create();
        $this->notifyLowStock($admin, 'Robusta Dampit');

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Stok Robusta Dampit menipis')
            ->assertSee('Segera ajukan restok.');
    }

    public function test_notification_page_groups_by_day_and_counts_unread(): void
    {
        $admin = User::factory()->create();
        Carbon::setTestNow('2026-12-20 08:15:00');
        $this->notifyLowStock($admin, 'Robusta Dampit');
        Carbon::setTestNow('2026-12-23 09:30:00');
        $this->notifyLowStock($admin, 'Arabika Toraja');
        Carbon::setTestNow('2026-12-24 10:45:00');
        $this->notifyLowStock($admin, 'Arabika Gayo');

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertSee('3 belum dibaca.')
            ->assertSeeInOrder([
                '<h2>Hari ini</h2>', 'Stok Arabika Gayo menipis', '10.45',
                '<h2>Kemarin</h2>', 'Stok Arabika Toraja menipis', '09.30',
                '<h2>Minggu, 20 Desember 2026</h2>', 'Stok Robusta Dampit menipis', '08.15',
            ], false);
    }

    public function test_guest_cannot_see_notifications(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    private function notifyLowStock(User $user, string $productName): Product
    {
        $product = Product::factory()->create(['name' => $productName, 'stock_kg' => 100, 'min_stock_kg' => 200]);
        $alert = StockAlert::create([
            'product_id' => $product->id,
            'stock_kg' => 100,
            'min_stock_kg' => 200,
            'status' => StockAlertStatus::Open,
        ]);

        $user->notify(new LowStockNotification($alert));

        return $product;
    }
}
