<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_gets_a_way_back_to_the_shop_when_a_page_is_missing(): void
    {
        $this->get('/alamat-yang-salah')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee(route('catalog.index'))
            ->assertSee(route('orders.track'));
    }

    public function test_staff_gets_a_way_back_to_the_dashboard_when_a_record_is_missing(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.products.edit', 999))
            ->assertNotFound()
            ->assertSee(route('admin.dashboard'))
            ->assertDontSee(route('catalog.index'));
    }

    public function test_owner_sees_why_an_admin_page_is_refused(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.products.index'))
            ->assertForbidden()
            ->assertSee('Anda tidak punya akses ke halaman ini.')
            ->assertSee(route('owner.dashboard'));
    }

    public function test_expired_form_offers_the_previous_page(): void
    {
        Route::middleware('web')->post('/uji-kedaluwarsa', fn () => throw new TokenMismatchException);

        $this->from(route('orders.track'))
            ->post('/uji-kedaluwarsa')
            ->assertStatus(419)
            ->assertSee('Halaman sudah kedaluwarsa')
            ->assertSee('href="'.route('orders.track').'"', false);
    }

    public function test_too_many_attempts_tells_how_long_to_wait(): void
    {
        $this->freezeSecond();

        foreach (range(1, 11) as $attempt) {
            $response = $this->from(route('orders.track'))->post(route('orders.track.store'), ['code' => 'FK-X', 'contact' => '081']);
        }

        $response->assertTooManyRequests()
            ->assertSee('Tunggu 60 detik, lalu coba lagi.')
            ->assertSee('href="'.route('orders.track').'"', false);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function serverErrors(): array
    {
        return [
            'kesalahan server' => [500, 'Ada masalah di website kami'],
            'sedang perbaikan' => [503, 'Website sedang tidak tersedia'],
        ];
    }

    #[DataProvider('serverErrors')]
    public function test_server_error_pages_work_without_the_database(int $status, string $title): void
    {
        config(['app.debug' => false]);
        Route::get('/uji-kesalahan', fn () => $status === 500 ? throw new RuntimeException('rahasia') : abort($status));
        DB::enableQueryLog();

        $this->get('/uji-kesalahan')
            ->assertStatus($status)
            ->assertSee($title)
            ->assertDontSee('rahasia');

        $this->assertSame([], DB::getQueryLog());
    }
}
