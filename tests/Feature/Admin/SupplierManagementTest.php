<?php

namespace Tests\Feature\Admin;

use App\Models\RestockRequest;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
    }

    public function test_admin_sees_supplier_list(): void
    {
        Supplier::factory()->create(['name' => 'Koperasi Tani Gayo', 'phone' => '081234567890']);

        $this->actingAs($this->admin)
            ->get(route('admin.suppliers.index'))
            ->assertOk()
            ->assertSee('Koperasi Tani Gayo')
            ->assertSee('081234567890')
            ->assertSee('Tambah supplier');
    }

    public function test_admin_can_create_supplier(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.suppliers.store'), [
                'name' => '  Koperasi   Tani Gayo ',
                'phone' => '+62 812-3456-7890',
                'address' => 'Takengon, Aceh Tengah',
            ])
            ->assertRedirect(route('admin.suppliers.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('suppliers', [
            'name' => 'Koperasi Tani Gayo',
            'phone' => '+62 812-3456-7890',
            'address' => 'Takengon, Aceh Tengah',
        ]);
    }

    public function test_address_is_optional(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.suppliers.store'), ['name' => 'CV Robusta Jaya', 'phone' => '021 555 1234', 'address' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull(Supplier::sole()->address);
    }

    public function test_supplier_is_validated(): void
    {
        Supplier::factory()->create(['name' => 'CV Robusta Jaya']);

        $this->actingAs($this->admin)
            ->post(route('admin.suppliers.store'), ['name' => 'CV Robusta Jaya', 'phone' => 'telepon saya'])
            ->assertSessionHasErrors(['name', 'phone']);

        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_admin_can_update_supplier_keeping_its_own_name(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'CV Robusta Jaya']);

        $this->actingAs($this->admin)
            ->put(route('admin.suppliers.update', $supplier), ['name' => 'CV Robusta Jaya', 'phone' => '0811111111', 'address' => 'Malang'])
            ->assertRedirect(route('admin.suppliers.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('0811111111', $supplier->fresh()->phone);
    }

    public function test_unused_supplier_can_be_deleted(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.suppliers.destroy', $supplier))
            ->assertRedirect(route('admin.suppliers.index'));

        $this->assertModelMissing($supplier);
    }

    public function test_supplier_used_in_restock_cannot_be_deleted(): void
    {
        $supplier = Supplier::factory()->create();
        RestockRequest::factory()->for($supplier)->create();

        $this->actingAs($this->admin)
            ->from(route('admin.suppliers.index'))
            ->delete(route('admin.suppliers.destroy', $supplier))
            ->assertRedirect(route('admin.suppliers.index'))
            ->assertSessionHasErrors('supplier');

        $this->assertModelExists($supplier);
    }

    public function test_owner_cannot_manage_suppliers(): void
    {
        $owner = User::factory()->owner()->create();
        $supplier = Supplier::factory()->create();

        $this->actingAs($owner)->get(route('admin.suppliers.index'))->assertForbidden();
        $this->actingAs($owner)->post(route('admin.suppliers.store'), ['name' => 'X', 'phone' => '0811111111'])->assertForbidden();
        $this->actingAs($owner)->delete(route('admin.suppliers.destroy', $supplier))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.suppliers.index'))->assertRedirect(route('login'));
    }
}
