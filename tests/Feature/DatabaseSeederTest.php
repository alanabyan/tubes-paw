<?php

namespace Tests\Feature;

use App\Enums\StockAlertStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_admin_owner_suppliers_and_products(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@fakoekopi.test')->firstOrFail();
        $owner = User::where('email', 'owner@fakoekopi.test')->firstOrFail();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertTrue(Hash::check('password', $admin->password));
        $this->assertSame(3, Supplier::count());
        $this->assertSame(6, Product::count());
    }

    public function test_seeded_stock_matches_stock_movements_and_has_price_history(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Product::all() as $product) {
            $movementTotal = StockMovement::whereBelongsTo($product)->sum('qty_kg');

            $this->assertEquals($product->stock_kg, $movementTotal, "Stok {$product->name} tidak sama dengan total mutasi.");
            $this->assertSame(
                $product->price_per_kg,
                ProductPrice::whereBelongsTo($product)->whereNull('effective_to')->sole()->price_per_kg,
            );
        }
    }

    public function test_seeder_opens_low_stock_alert_for_product_below_minimum(): void
    {
        $this->seed(DatabaseSeeder::class);

        $alert = StockAlert::query()->where('status', StockAlertStatus::Open)->sole();

        $this->assertSame('Arabika Flores Bajawa', $alert->product->name);
        $this->assertSame(1, User::query()->admins()->sole()->unreadNotifications()->count());
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertSame(3, Supplier::count());
        $this->assertSame(6, Product::count());
        $this->assertSame(6, StockMovement::count());
    }

    public function test_production_seeding_refuses_default_password(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);

        $this->app->make(UserSeeder::class)->run();
    }
}
