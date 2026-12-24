<?php

namespace Tests\Feature;

use App\Enums\CoffeeType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_active_products_with_price_and_stock(): void
    {
        Product::factory()->create([
            'name' => 'Arabika Gayo',
            'price_per_kg' => 165000,
            'stock_kg' => 1200,
            'min_order_kg' => 50,
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Arabika Gayo')
            ->assertSee('165.000')
            ->assertSee('1.200 kg')
            ->assertSee('50 kg');
    }

    public function test_inactive_products_are_hidden(): void
    {
        Product::factory()->inactive()->create(['name' => 'Produk Disembunyikan']);

        $this->get(route('catalog.index'))->assertDontSee('Produk Disembunyikan');
    }

    public function test_available_stock_subtracts_unpaid_unexpired_reservations(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500]);
        $this->reserve($product, 80, OrderStatus::PendingPayment, now()->addHours(5));

        $this->assertEquals(420, $this->catalogProduct($product)->availableStockKg());
        $this->get(route('catalog.index'))->assertSee('420 kg');
    }

    public function test_expired_paid_and_failed_orders_do_not_reserve_stock(): void
    {
        $product = Product::factory()->create(['stock_kg' => 500]);
        $this->reserve($product, 60, OrderStatus::PendingPayment, now()->subMinute());
        $this->reserve($product, 70, OrderStatus::Paid, now()->addHours(5));
        $this->reserve($product, 90, OrderStatus::Expired, now()->subHour());

        $this->assertEquals(500, $this->catalogProduct($product)->availableStockKg());
    }

    public function test_product_is_out_of_stock_when_available_is_below_minimum_order(): void
    {
        $product = Product::factory()->create(['name' => 'Flores Bajawa', 'stock_kg' => 120, 'min_order_kg' => 50]);
        $this->reserve($product, 80, OrderStatus::PendingPayment, now()->addHours(5));

        $this->assertFalse($this->catalogProduct($product)->canBeOrdered());
        $this->get(route('catalog.index'))->assertSee('Stok habis');
    }

    public function test_catalog_can_be_filtered_by_coffee_type(): void
    {
        Product::factory()->create(['name' => 'Arabika Toraja', 'type' => CoffeeType::Arabika]);
        Product::factory()->create(['name' => 'Robusta Dampit', 'type' => CoffeeType::Robusta]);

        $this->get(route('catalog.index', ['jenis' => 'robusta']))
            ->assertOk()
            ->assertSee('Robusta Dampit')
            ->assertDontSee('Arabika Toraja');
    }

    public function test_unknown_filter_shows_all_products(): void
    {
        Product::factory()->create(['name' => 'Arabika Toraja', 'type' => CoffeeType::Arabika]);

        $this->get(route('catalog.index', ['jenis' => 'liberika']))
            ->assertOk()
            ->assertSee('Arabika Toraja');
    }

    public function test_catalog_card_links_to_product_detail(): void
    {
        $product = Product::factory()->create();

        $this->get(route('catalog.index'))->assertSee(route('catalog.show', $product));
    }

    public function test_guest_sees_product_detail_with_quantity_form(): void
    {
        $product = Product::factory()->create([
            'name' => 'Arabika Toraja Sapan',
            'origin' => 'Toraja Utara, Sulawesi Selatan',
            'price_per_kg' => 175000,
            'stock_kg' => 800,
            'min_order_kg' => 50,
        ]);
        $this->reserve($product, 100, OrderStatus::PendingPayment, now()->addHours(5));

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Arabika Toraja Sapan')
            ->assertSee('Toraja Utara, Sulawesi Selatan')
            ->assertSee('175.000')
            ->assertSee('700 kg')
            ->assertSee('name="qty_kg"', false)
            ->assertSee('min="50"', false)
            ->assertSee('max="700"', false)
            ->assertSee('data-qty-guard', false)
            ->assertSee('8.750.000');
    }

    public function test_product_detail_shows_out_of_stock_message_without_form(): void
    {
        $product = Product::factory()->create(['stock_kg' => 30, 'min_order_kg' => 50]);

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Stok habis')
            ->assertDontSee('name="qty_kg"', false);
    }

    public function test_inactive_product_detail_is_not_found(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->get(route('catalog.show', $product))->assertNotFound();
    }

    public function test_unknown_product_detail_is_not_found(): void
    {
        $this->get('/produk/999')->assertNotFound();
        $this->get('/produk/abc')->assertNotFound();
    }

    public function test_product_page_shows_its_own_photo_and_falls_back_to_the_sample_photo(): void
    {
        $withPhoto = Product::factory()->create(['name' => 'Robusta Dampit', 'image_path' => 'images/produk/dampit.png']);
        $withoutPhoto = Product::factory()->create(['image_path' => null]);

        $this->get(route('catalog.show', $withPhoto))
            ->assertSee(asset('images/produk/kecil/dampit-besar.webp'))
            ->assertSee('alt="Biji kopi Robusta Dampit"', false);

        $this->get(route('catalog.show', $withoutPhoto))
            ->assertDontSee('-besar.webp')
            ->assertSee('upload.wikimedia.org');
    }

    public function test_price_rows_carry_the_product_photo_for_the_hover_preview(): void
    {
        Product::factory()->create(['name' => 'Arabika Gayo', 'image_path' => 'images/produk/gayo.png']);
        Product::factory()->create(['name' => 'Tanpa Foto', 'image_path' => null]);

        $response = $this->get(route('catalog.index'))
            ->assertSee('data-row-preview', false)
            ->assertSee('data-preview="'.asset('images/produk/kecil/gayo.webp').'"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'data-preview="'));
    }

    public function test_price_row_add_button_puts_the_minimum_order_in_the_cart(): void
    {
        $product = Product::factory()->create(['min_order_kg' => 50, 'stock_kg' => 500]);
        Product::factory()->create(['name' => 'Kopi Habis', 'stock_kg' => 0]);

        $response = $this->get(route('catalog.index'))
            ->assertSee('action="'.route('cart.store').'"', false)
            ->assertSee('name="product_id" value="'.$product->id.'"', false)
            ->assertSee('name="qty_kg" value="50"', false);

        // Produk yang stoknya habis tidak punya tombol Tambah.
        $this->assertSame(1, substr_count($response->getContent(), 'name="product_id"'));
    }

    private function reserve(Product $product, int $qtyKg, OrderStatus $status, $expiresAt): void
    {
        OrderItem::factory()
            ->for(Order::factory()->state(['status' => $status, 'expires_at' => $expiresAt]))
            ->for($product)
            ->create(['qty_kg' => $qtyKg]);
    }

    private function catalogProduct(Product $product): Product
    {
        return Product::query()->withReservedKg()->findOrFail($product->id);
    }
}
