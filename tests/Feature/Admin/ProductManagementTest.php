<?php

namespace Tests\Feature\Admin;

use App\Enums\CoffeeType;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Arabika Gayo Full Wash',
            'type' => CoffeeType::Arabika->value,
            'origin' => 'Aceh Tengah, Aceh',
            'price_per_kg' => 165000,
            'min_order_kg' => 50,
            'min_stock_kg' => 200,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_sees_product_list(): void
    {
        Product::factory()->create(['name' => 'Robusta Dampit']);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Robusta Dampit')
            ->assertSee('Tambah produk');
    }

    public function test_product_list_can_be_searched_by_name_and_origin(): void
    {
        Product::factory()->create(['name' => 'Arabika Gayo', 'origin' => 'Aceh Tengah']);
        Product::factory()->create(['name' => 'Robusta Dampit', 'origin' => 'Kabupaten Malang']);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index', ['q' => ' aceh  arabika ']))
            ->assertSee('1 produk cocok')
            ->assertSee('Arabika Gayo')
            ->assertDontSee('Robusta Dampit');

        $this->get(route('admin.products.index', ['q' => 'toraja']))
            ->assertSee('Tidak ada produk yang cocok.')
            ->assertSee('value="toraja"', false);
    }

    public function test_product_list_is_grouped_by_type_with_stock_against_its_minimum(): void
    {
        Product::factory()->create(['name' => 'Robusta Dampit', 'type' => CoffeeType::Robusta, 'stock_kg' => 2000, 'min_stock_kg' => 300]);
        Product::factory()->create(['name' => 'Gayo Lama', 'type' => CoffeeType::Arabika, 'stock_kg' => 900, 'min_stock_kg' => 200, 'is_active' => false]);
        Product::factory()->create(['name' => 'Toraja Sapan', 'type' => CoffeeType::Arabika, 'stock_kg' => 120, 'min_stock_kg' => 150]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSeeInOrder([
                '<h2>Arabika</h2>',
                'Toraja Sapan', '120 kg', 'Menipis', '150 kg', 'Nonaktifkan',
                'Gayo Lama', 'Nonaktif', '900 kg', 'Aktifkan',
                '<h2>Robusta</h2>',
                'Robusta Dampit', '2.000 kg',
            ], false);
    }

    public function test_empty_stock_without_minimum_shows_an_empty_bar(): void
    {
        Product::factory()->create(['stock_kg' => 0, 'min_stock_kg' => 0]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index'))
            ->assertSee('--fill: 0;', false);
    }

    public function test_admin_can_create_product_with_zero_stock_and_price_history(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload(['stock_kg' => 999]))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status');

        $product = Product::where('name', 'Arabika Gayo Full Wash')->sole();

        $this->assertSame(CoffeeType::Arabika, $product->type);
        $this->assertSame(165000, $product->price_per_kg);
        $this->assertEquals(0, $product->stock_kg);
        $this->assertTrue($product->is_active);
        $this->assertSame($this->admin->id, $product->prices()->sole()->changed_by);
    }

    public function test_changing_price_on_edit_adds_price_history(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 150000, 'stock_kg' => 500]);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->validPayload([
                'name' => $product->name,
                'price_per_kg' => 175000,
                'stock_kg' => 1,
            ]))
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame(175000, $product->price_per_kg);
        $this->assertEquals(500, $product->stock_kg);
        $this->assertSame(1, $product->prices()->whereNull('effective_to')->count());
        $this->assertSame(175000, $product->prices()->whereNull('effective_to')->sole()->price_per_kg);
    }

    public function test_unchecked_active_box_deactivates_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->validPayload([
                'name' => $product->name,
                'is_active' => '0',
            ]));

        $this->assertFalse($product->refresh()->is_active);
    }

    public function test_toggle_button_switches_active_status(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin)
            ->patch(route('admin.products.toggle-active', $product))
            ->assertSessionHas('status');

        $this->assertFalse($product->refresh()->is_active);
    }

    public function test_invalid_input_is_rejected_with_indonesian_messages(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload([
                'name' => '',
                'type' => 'liberika',
                'price_per_kg' => 0,
                'min_order_kg' => 49,
            ]))
            ->assertSessionHasErrors([
                'name' => 'Nama produk wajib diisi.',
                'type' => 'Jenis kopi yang dipilih tidak valid.',
                'price_per_kg' => 'Harga per kg harus lebih dari 0.',
                'min_order_kg' => 'Minimal order tidak boleh kurang dari 50 kg.',
            ]);

        $this->assertSame(0, Product::count());
    }

    public function test_product_name_must_be_unique(): void
    {
        Product::factory()->create(['name' => 'Arabika Gayo Full Wash']);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload())
            ->assertSessionHasErrors(['name' => 'Nama produk sudah digunakan.']);
    }

    public function test_edit_page_shows_price_history(): void
    {
        $product = Product::factory()->create(['price_per_kg' => 150000]);
        $product->prices()->create(['price_per_kg' => 150000, 'effective_from' => now(), 'changed_by' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Riwayat harga')
            ->assertSee('150.000')
            ->assertSee('Berlaku')
            ->assertSee('value="150000"', false);
    }

    public function test_owner_cannot_manage_products(): void
    {
        $owner = User::factory()->owner()->create();
        $product = Product::factory()->create();

        $this->actingAs($owner)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($owner)->post(route('admin.products.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.products.toggle-active', $product))->assertForbidden();
    }
}
