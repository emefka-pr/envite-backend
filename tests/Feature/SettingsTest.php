<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/settings')->assertRedirect(route('login'));
    }

    public function test_customer_can_view_settings_page(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->get('/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/index')
                ->where('profile.email', 'customer@example.com')
                ->where('profile.role', 'customer'));
    }

    public function test_admin_can_view_settings_page(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');

        $this->actingAs($admin)->get('/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/index')
                ->where('profile.role', 'admin'));
    }

    public function test_user_can_update_profile(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->put('/settings/profile', [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'phone' => '08987654321',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'phone' => '08987654321',
        ]);
    }

    public function test_profile_email_must_be_unique(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeUser('admin', 'admin@example.com');

        $this->actingAs($customer)->put('/settings/profile', [
            'name' => $customer->name,
            'email' => 'admin@example.com',
            'phone' => $customer->phone,
        ])->assertSessionHasErrors('email');
    }

    public function test_user_can_keep_own_email(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->put('/settings/profile', [
            'name' => $customer->name,
            'email' => 'customer@example.com',
            'phone' => $customer->phone,
        ])->assertSessionHasNoErrors();
    }

    public function test_user_can_update_password(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-secret-password', $customer->fresh()->password));
    }

    public function test_update_password_rejects_wrong_current_password(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->put('/settings/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_update_password_rejects_mismatched_confirmation(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');
    }

    protected function makeUser(string $role, string $email = 'customer@example.com'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
