<?php

namespace Tests\Feature\Admin;

use App\Actions\UpdateProductPrice;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PricePageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Rina Admin']);
    }

    public function test_only_admin_can_open_and_change_prices(): void
    {
        $product = $this->productWithPrice(150_000);
        $owner = User::factory()->owner()->create();

        $this->get(route('admin.prices.index'))->assertRedirect(route('login'));
        $this->actingAs($owner)->get(route('admin.prices.index'))->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.prices.update', $product), ['price_per_kg' => 1])->assertForbidden();

        $this->assertSame(150_000, $product->fresh()->price_per_kg);
    }

    public function test_page_lists_current_prices_including_inactive_products(): void
    {
        $this->productWithPrice(150_000, ['name' => 'Arabika Gayo']);
        $this->productWithPrice(95_000, ['name' => 'Robusta Lampung', 'is_active' => false]);

        $this->actingAs($this->admin)
            ->get(route('admin.prices.index'))
            ->assertOk()
            ->assertSeeInOrder(['Arabika Gayo', '150.000', 'Robusta Lampung', 'Nonaktif', '95.000'])
            ->assertSee('Harga awal');
    }

    public function test_admin_changes_price_and_history_is_recorded(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $product = $this->productWithPrice(150_000, ['name' => 'Arabika Gayo']);

        Carbon::setTestNow('2026-12-15 09:30:00');
        $this->actingAs($this->admin)
            ->patch(route('admin.prices.update', $product), ['price_per_kg' => '165000'])
            ->assertRedirect(route('admin.prices.index'))
            ->assertSessionHas('status', "Harga Arabika Gayo diubah dari Rp\u{a0}150.000 menjadi Rp\u{a0}165.000 per kg. Pesanan yang sudah dibuat tetap memakai harga lama.");

        $this->assertSame(165_000, $product->fresh()->price_per_kg);
        $this->assertSame(2, $product->prices()->count());
        $current = $product->prices()->whereNull('effective_to')->sole();
        $this->assertSame(165_000, $current->price_per_kg);
        $this->assertSame($this->admin->id, $current->changed_by);
        $this->assertSame('2026-12-15 09:30:00', $product->prices()->where('price_per_kg', 150_000)->sole()->effective_to->toDateTimeString());

        $this->get(route('admin.prices.index'))
            ->assertSeeInOrder(['Riwayat harga', 'Sejak 15 Des 2026, 09.30', 'Diubah Rina Admin', '165.000', '+', '15.000', 'Berlaku', '1 Des sampai 15 Des 2026', 'Dicatat sistem', '150.000', 'Harga awal']);
    }

    public function test_price_with_thousand_separators_is_accepted(): void
    {
        $product = $this->productWithPrice(150_000);

        $this->actingAs($this->admin)
            ->patch(route('admin.prices.update', $product), ['price_per_kg' => '1.165.000'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1_165_000, $product->fresh()->price_per_kg);
    }

    public function test_price_replaced_on_the_same_day_shows_hours(): void
    {
        Carbon::setTestNow('2026-12-15 09:10:00');
        $product = $this->productWithPrice(150_000);

        Carbon::setTestNow('2026-12-15 11:05:00');
        app(UpdateProductPrice::class)->handle($product, 155_000, $this->admin);

        $this->actingAs($this->admin)
            ->get(route('admin.prices.index'))
            ->assertSee('15 Des 2026, 09.10 sampai 11.05');
    }

    public function test_price_decrease_is_shown_as_negative_change(): void
    {
        $product = $this->productWithPrice(150_000);

        $this->actingAs($this->admin)->patch(route('admin.prices.update', $product), ['price_per_kg' => 140_000]);

        $this->get(route('admin.prices.index'))->assertSee('−', false)->assertSee('10.000');
    }

    public function test_same_price_does_not_add_history(): void
    {
        $product = $this->productWithPrice(150_000, ['name' => 'Arabika Gayo']);

        $this->actingAs($this->admin)
            ->patch(route('admin.prices.update', $product), ['price_per_kg' => 150_000])
            ->assertSessionHas('status', "Harga Arabika Gayo tetap Rp\u{a0}150.000/kg, tidak ada perubahan.");

        $this->assertSame(1, $product->prices()->count());
    }

    public function test_invalid_price_is_rejected_per_row(): void
    {
        $product = $this->productWithPrice(150_000);
        $other = $this->productWithPrice(90_000);
        $bag = 'price'.$product->id;

        foreach (['0', '-5000', '150000.5', '150.00', '1650.000', 'abc', ''] as $invalid) {
            $this->actingAs($this->admin)
                ->from(route('admin.prices.index'))
                ->patch(route('admin.prices.update', $product), ['price_per_kg' => $invalid])
                ->assertRedirect(route('admin.prices.index'))
                ->assertSessionHasErrorsIn($bag, 'price_per_kg');
        }

        $this->assertSame(150_000, $product->fresh()->price_per_kg);
        $this->assertSame(1, $product->prices()->count());

        $this->from(route('admin.prices.index'))->patch(route('admin.prices.update', $product), ['price_per_kg' => '0']);
        $this->get(route('admin.prices.index'))
            ->assertSee('aria-describedby="price-'.$product->id.'-error"', false)
            ->assertDontSee('aria-describedby="price-'.$other->id.'-error"', false)
            ->assertSee('Harga per kg harus lebih dari 0.');
    }

    public function test_history_can_be_filtered_per_product(): void
    {
        $gayo = $this->productWithPrice(150_000, ['name' => 'Arabika Gayo']);
        $this->productWithPrice(91_234, ['name' => 'Robusta Lampung']);
        app(UpdateProductPrice::class)->handle($gayo, 160_000, $this->admin);

        $response = $this->actingAs($this->admin)->get(route('admin.prices.index', ['produk' => $gayo->id]));

        $response->assertOk();
        $this->assertSame(2, substr_count($response->getContent(), 'data-history-row'));
        $this->assertSame(1, substr_count($response->getContent(), 'Rp&nbsp;91.234') + substr_count($response->getContent(), "Rp\u{a0}91.234"));
    }

    public function test_existing_order_keeps_old_price_after_change(): void
    {
        $product = $this->productWithPrice(150_000);
        $item = OrderItem::factory()
            ->for(Order::factory()->state(['status' => OrderStatus::Paid]))
            ->for($product)
            ->create(['qty_kg' => 60, 'price_per_kg' => 150_000, 'subtotal' => 9_000_000]);

        $this->actingAs($this->admin)->patch(route('admin.prices.update', $product), ['price_per_kg' => 175_000]);

        $item->refresh();
        $this->assertSame(150_000, $item->price_per_kg);
        $this->assertSame(9_000_000, $item->subtotal);
        $this->assertSame(175_000, $product->fresh()->price_per_kg);
    }

    public function test_price_menu_is_active_in_panel(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSee(route('admin.prices.index'))
            ->assertDontSee('segera');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function productWithPrice(int $price, array $attributes = []): Product
    {
        $product = Product::factory()->create(['price_per_kg' => $price, ...$attributes]);

        return app(UpdateProductPrice::class)->handle($product, $price, null);
    }
}
