<?php

namespace Tests\Feature\Auth;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard', false)
            ->assertSee('Semua pesanan sudah dikerjakan');
    }

    public function test_owner_can_open_owner_dashboard(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Owner');
    }

    public function test_admin_cannot_open_owner_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('owner.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }

    public function test_owner_cannot_open_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }

    public function test_dashboard_lists_stock_with_indonesian_formatting_and_low_stock_badge(): void
    {
        Product::factory()->create([
            'name' => 'Arabika Gayo',
            'stock_kg' => 1200,
            'min_stock_kg' => 200,
            'price_per_kg' => 165000,
        ]);
        Product::factory()->create([
            'name' => 'Arabika Flores',
            'stock_kg' => 120,
            'min_stock_kg' => 150,
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Arabika Gayo')
            ->assertSee('1.200 kg')
            ->assertSee('165.000')
            ->assertSee('Menipis')
            ->assertSee('1 menipis');
    }

    public function test_menu_shows_only_links_for_the_users_role(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertSee('Supplier')
            ->assertDontSee('Persetujuan restok');

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('owner.dashboard'))
            ->assertSee('Persetujuan restok')
            ->assertDontSee('Supplier');
    }
}
