<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('auth/login'));
    }

    public function test_guest_is_redirected_to_login_when_visiting_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $this->makeUser();

        $response = $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_admin_is_redirected_to_admin_dashboard_after_login(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);
        $admin->markEmailAsVerified();

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_login_with_wrong_password_shows_error(): void
    {
        $this->makeUser();

        $response = $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_too_many_attempts(): void
    {
        $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'customer@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_login_with_inactive_account_is_rejected_with_generic_message(): void
    {
        $this->makeUser(status: 'suspended');

        $response = $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $errors = session('errors')->all();

        // Anti-enumeration: pesan akun non-aktif harus IDENTIK dengan kredensial salah.
        $this->assertSame('The provided credentials do not match our records.', reset($errors));
        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    protected function makeUser(string $status = 'active'): User
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'status' => $status,
        ]);
        $user->markEmailAsVerified();

        return $user;
    }
}
