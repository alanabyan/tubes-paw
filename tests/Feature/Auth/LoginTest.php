<?php

namespace Tests\Feature\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_shown_in_indonesian(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk staf')
            ->assertSee('Untuk admin dan pemilik Fakoe Kopi.')
            ->assertSee('name="remember"', false)
            ->assertSee('href="'.route('home').'"', false);
    }

    public function test_password_is_hidden_by_default_with_a_button_to_show_it(): void
    {
        $this->get(route('login'))
            ->assertSeeInOrder(['id="password"', 'type="password"', 'data-password-toggle="password"', 'aria-label="Lihat password"'], false);
    }

    public function test_logout_message_is_shown_on_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertSeeInOrder(['Masuk staf', 'Anda sudah keluar.', 'name="email"'], false);
    }

    public function test_failed_login_keeps_email_and_shows_error_under_the_field(): void
    {
        $admin = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), ['email' => $admin->email, 'password' => 'salah']);

        $this->get(route('login'))
            ->assertSee('value="'.$admin->email.'"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('Email atau password salah.');
    }

    public function test_admin_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->create();

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_owner_is_redirected_to_owner_dashboard(): void
    {
        $owner = User::factory()->owner()->create();

        $this->post(route('login.store'), ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect(route('owner.dashboard'));

        $this->assertAuthenticatedAs($owner);
    }

    public function test_wrong_password_is_rejected_with_indonesian_message(): void
    {
        $admin = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $admin->email, 'password' => 'salah'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
    }

    public function test_empty_fields_show_indonesian_validation_messages(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors([
                'email' => 'Email wajib diisi.',
                'password' => 'Password wajib diisi.',
            ]);
    }

    public function test_login_is_locked_after_too_many_failed_attempts(): void
    {
        $admin = User::factory()->create();

        for ($attempt = 0; $attempt < LoginRequest::MAX_ATTEMPTS; $attempt++) {
            $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'salah']);
        }

        $response = $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_logged_in_user_opening_login_is_sent_to_their_dashboard(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route('login'))
            ->assertRedirect(route('owner.dashboard'));
    }

    public function test_user_can_logout(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_guest_cannot_open_dashboards(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('owner.dashboard'))->assertRedirect(route('login'));
    }
}
