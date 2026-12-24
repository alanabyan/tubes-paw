<?php

namespace Tests\Feature;

use App\Actions\ApplyStockMovement;
use App\Enums\RestockStatus;
use App\Enums\StockAlertStatus;
use App\Enums\StockMovementType;
use App\Http\Requests\Admin\ReceiveRestockRequest;
use App\Models\Product;
use App\Models\RestockRequest;
use App\Models\StockAlert;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\RestockDecidedNotification;
use App\Notifications\RestockRequestedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestockFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->owner = User::factory()->owner()->create();
        $this->supplier = Supplier::factory()->create(['name' => 'Koperasi Tani Gayo']);
    }

    public function test_full_flow_from_low_stock_alert_to_received_stock(): void
    {
        $product = Product::factory()->create(['name' => 'Arabika Gayo', 'stock_kg' => 300, 'min_stock_kg' => 200]);
        app(ApplyStockMovement::class)->handle($product, -150, StockMovementType::Sale);
        $alert = StockAlert::sole();

        // 1. Admin mengajukan.
        $this->actingAs($this->admin)
            ->post(route('admin.restocks.store'), ['product_id' => $product->id, 'supplier_id' => $this->supplier->id, 'requested_kg' => 500])
            ->assertRedirect(route('admin.restocks.index'));

        $restock = RestockRequest::sole();
        $this->assertSame(RestockStatus::Pending, $restock->status);
        $this->assertTrue($restock->requestedBy->is($this->admin));
        $this->assertNull($restock->approved_by);
        $this->assertSame($restock->id, $alert->fresh()->restock_request_id);
        $this->assertSame(RestockRequestedNotification::class, $this->owner->notifications()->sole()->type);

        // 2. Owner menyetujui.
        $this->actingAs($this->owner)
            ->patch(route('owner.restocks.approve', $restock))
            ->assertRedirect(route('owner.restocks.index'));

        $this->assertSame(RestockStatus::Approved, $restock->fresh()->status);
        $this->assertTrue($restock->fresh()->approvedBy->is($this->owner));
        $this->assertSame(1, $this->admin->notifications()->where('type', RestockDecidedNotification::class)->count());

        // 3. Admin mencatat barang datang (lebih sedikit dari yang diajukan).
        $this->actingAs($this->admin)
            ->patch(route('admin.restocks.receive', $restock), ['received_kg' => 480.5])
            ->assertRedirect(route('admin.restocks.index'))
            ->assertSessionHasNoErrors();

        $restock->refresh();
        $this->assertSame(RestockStatus::Received, $restock->status);
        $this->assertEquals(480.5, $restock->received_kg);
        $this->assertEquals(630.5, $product->fresh()->stock_kg);
        $this->assertSame(StockAlertStatus::Closed, $alert->fresh()->status);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $this->admin->id,
            'type' => 'restock',
            'qty_kg' => 480.5,
            'note' => "Restok #{$restock->id} dari Koperasi Tani Gayo",
        ]);
    }

    public function test_owner_can_reject(): void
    {
        $restock = $this->pendingRestock();

        $this->actingAs($this->owner)->patch(route('owner.restocks.reject', $restock));

        $this->assertSame(RestockStatus::Rejected, $restock->fresh()->status);
        $this->assertTrue($restock->fresh()->approvedBy->is($this->owner));
        $this->assertStringContainsString('ditolak', $restock->requestedBy->notifications()->sole()->data['title']);
    }

    public function test_decided_request_cannot_be_decided_again(): void
    {
        $restock = $this->pendingRestock(['status' => RestockStatus::Rejected, 'approved_by' => $this->owner->id]);

        $this->actingAs($this->owner)
            ->from(route('owner.restocks.index'))
            ->patch(route('owner.restocks.approve', $restock))
            ->assertSessionHasErrors('restock');

        $this->assertSame(RestockStatus::Rejected, $restock->fresh()->status);
    }

    public function test_pending_request_cannot_be_received(): void
    {
        $restock = $this->pendingRestock();

        $this->actingAs($this->admin)
            ->patch(route('admin.restocks.receive', $restock), ['received_kg' => 100])
            ->assertSessionHasErrorsIn(ReceiveRestockRequest::errorBagFor($restock->id), 'received_kg');

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_received_request_cannot_add_stock_twice(): void
    {
        $product = Product::factory()->create(['stock_kg' => 100]);
        $restock = $this->pendingRestock(['product_id' => $product->id, 'status' => RestockStatus::Approved, 'approved_by' => $this->owner->id]);

        $this->actingAs($this->admin)->patch(route('admin.restocks.receive', $restock), ['received_kg' => 200]);
        $this->actingAs($this->admin)
            ->patch(route('admin.restocks.receive', $restock), ['received_kg' => 200])
            ->assertSessionHasErrorsIn(ReceiveRestockRequest::errorBagFor($restock->id), 'received_kg');

        $this->assertEquals(300, $product->fresh()->stock_kg);
    }

    public function test_product_cannot_have_two_running_requests(): void
    {
        $product = Product::factory()->create();
        $this->pendingRestock(['product_id' => $product->id, 'status' => RestockStatus::Approved]);

        $this->actingAs($this->admin)
            ->post(route('admin.restocks.store'), ['product_id' => $product->id, 'supplier_id' => $this->supplier->id, 'requested_kg' => 500])
            ->assertRedirect(route('admin.restocks.index').'#ajukan')
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('restock_requests', 1);
    }

    public function test_new_request_allowed_after_previous_was_received_or_rejected(): void
    {
        $product = Product::factory()->create();
        $this->pendingRestock(['product_id' => $product->id, 'status' => RestockStatus::Received]);
        $this->pendingRestock(['product_id' => $product->id, 'status' => RestockStatus::Rejected]);

        $this->actingAs($this->admin)
            ->post(route('admin.restocks.store'), ['product_id' => $product->id, 'supplier_id' => $this->supplier->id, 'requested_kg' => 500])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('restock_requests', 3);
    }

    public function test_restock_request_is_validated(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.restocks.store'), ['product_id' => 999, 'supplier_id' => 999, 'requested_kg' => 0])
            ->assertRedirect(route('admin.restocks.index').'#ajukan')
            ->assertSessionHasErrors(['product_id', 'supplier_id', 'requested_kg']);
    }

    public function test_form_preselects_product_from_dashboard_link_and_shows_its_stock(): void
    {
        $product = Product::factory()->create(['name' => 'Arabika Flores Bajawa', 'stock_kg' => 120, 'min_stock_kg' => 200]);
        $this->pendingRestock(['product_id' => $product->id, 'requested_kg' => 300]);

        $this->actingAs($this->admin)
            ->get(route('admin.restocks.index', ['product' => $product->id]))
            ->assertOk()
            ->assertSee('value="'.$product->id.'" selected', false)
            ->assertSee('data-stock-note-output>Stok 120 kg, menipis. Restok 300 kg masih berjalan.<', false);
    }

    public function test_request_list_can_be_searched_by_product(): void
    {
        $gayo = Product::factory()->create(['name' => 'Arabika Gayo', 'origin' => 'Aceh Tengah']);
        $this->pendingRestock(['product_id' => $gayo->id, 'requested_kg' => 311]);
        $this->pendingRestock(['product_id' => Product::factory()->create(['name' => 'Robusta Dampit', 'origin' => 'Malang'])->id, 'requested_kg' => 422]);

        $this->actingAs($this->admin)
            ->get(route('admin.restocks.index', ['q' => 'aceh GAYO']))
            ->assertSee('1 pengajuan cocok')
            ->assertSee('<strong>Arabika Gayo</strong>', false)
            ->assertDontSee('<strong>Robusta Dampit</strong>', false);

        $this->get(route('admin.restocks.index', ['q' => 'toraja']))->assertSee('Tidak ada pengajuan untuk produk itu.');
    }

    public function test_search_does_not_hide_goods_waiting_to_be_received(): void
    {
        $approved = $this->pendingRestock(['status' => RestockStatus::Approved, 'approved_by' => $this->owner->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.restocks.index', ['q' => 'tidak-ada']))
            ->assertSee(route('admin.restocks.receive', $approved));
    }

    public function test_old_create_address_redirects_to_the_form_on_the_restock_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.restocks.create', ['product' => 7]))
            ->assertRedirect(route('admin.restocks.index', ['product' => 7]).'#ajukan');
    }

    public function test_received_and_rejected_requests_show_their_outcome(): void
    {
        $this->pendingRestock(['status' => RestockStatus::Received, 'received_kg' => 480.5, 'approved_by' => $this->owner->id]);
        $this->pendingRestock(['status' => RestockStatus::Rejected, 'approved_by' => $this->owner->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.restocks.index'))
            ->assertSeeInOrder(["Ditolak {$this->owner->name}", '480,5 kg', 'diterima']);
    }

    public function test_form_asks_for_supplier_when_none_exist(): void
    {
        Supplier::query()->delete();
        Product::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.restocks.index'))
            ->assertOk()
            ->assertSee('Belum ada supplier.');
    }

    public function test_admin_list_shows_receive_form_only_for_approved_requests(): void
    {
        $approved = $this->pendingRestock(['status' => RestockStatus::Approved, 'approved_by' => $this->owner->id]);
        $pending = $this->pendingRestock();

        $this->actingAs($this->admin)
            ->get(route('admin.restocks.index'))
            ->assertOk()
            ->assertSee(route('admin.restocks.receive', $approved))
            ->assertDontSee(route('admin.restocks.receive', $pending))
            ->assertSee('Menunggu persetujuan');
    }

    public function test_owner_sees_pending_requests_and_dashboard_reminder(): void
    {
        $this->pendingRestock(['product_id' => Product::factory()->create(['name' => 'Robusta Dampit'])->id]);

        $this->actingAs($this->owner)
            ->get(route('owner.restocks.index'))
            ->assertOk()
            ->assertSee('1 pengajuan menunggu keputusan')
            ->assertSee('Robusta Dampit');

        $this->actingAs($this->owner)
            ->get(route('owner.dashboard'))
            ->assertSee('1 restok menunggu persetujuan Anda');
    }

    public function test_owner_sees_what_approval_does_to_the_stock(): void
    {
        $flores = Product::factory()->create(['stock_kg' => 120, 'min_stock_kg' => 150]);
        $this->pendingRestock(['product_id' => $flores->id, 'requested_kg' => 330]);
        $unlimited = Product::factory()->create(['stock_kg' => 0, 'min_stock_kg' => 0]);
        $this->pendingRestock(['product_id' => $unlimited->id, 'requested_kg' => 100]);
        $critical = Product::factory()->create(['stock_kg' => 10, 'min_stock_kg' => 500]);
        $this->pendingRestock(['product_id' => $critical->id, 'requested_kg' => 50]);

        // Skala 3 kali batas minimum: 120/150 = 0,8 dan 450/150 = 3.
        $this->actingAs($this->owner)
            ->get(route('owner.restocks.index'))
            ->assertOk()
            ->assertSeeInOrder([
                '120 kg', '450 kg', '--fill: 0.2667; --after: 1; --min: 0.3333', 'stok sedang menipis',
                '100 kg', '--fill: 0; --after: 1;', 'Tanpa batas minimum',
                '60 kg', 'tetap menipis setelah restok',
            ], false);
    }

    public function test_owner_page_without_pending_requests_shows_only_the_history(): void
    {
        $this->pendingRestock(['status' => RestockStatus::Received, 'received_kg' => 480.5, 'approved_by' => $this->owner->id]);

        $this->actingAs($this->owner)
            ->get(route('owner.restocks.index'))
            ->assertSee('Tidak ada pengajuan yang menunggu keputusan.')
            ->assertDontSee('data-restock-decision', false)
            ->assertSeeInOrder(['Riwayat', '480,5 kg', 'Barang diterima', $this->owner->name]);
    }

    public function test_admin_cannot_approve_and_owner_cannot_submit_or_receive(): void
    {
        $restock = $this->pendingRestock();

        $this->actingAs($this->admin)->patch(route('owner.restocks.approve', $restock))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.restocks.create'))->assertForbidden();
        $this->actingAs($this->owner)->patch(route('admin.restocks.receive', $restock), ['received_kg' => 1])->assertForbidden();

        $this->assertSame(RestockStatus::Pending, $restock->fresh()->status);
    }

    public function test_dashboard_alert_links_to_restock_form(): void
    {
        $product = Product::factory()->create(['stock_kg' => 300, 'min_stock_kg' => 200]);
        app(ApplyStockMovement::class)->handle($product, -150, StockMovementType::Sale);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSee(route('admin.restocks.index', ['product' => $product->id]).'#ajukan', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function pendingRestock(array $attributes = []): RestockRequest
    {
        return RestockRequest::factory()->create([
            'supplier_id' => $this->supplier->id,
            'requested_by' => $this->admin->id,
            ...$attributes,
        ]);
    }
}
