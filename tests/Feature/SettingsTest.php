<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_update_password_revokes_remember_token_and_other_sessions(): void
    {
        $customer = $this->makeUser('customer');
        $customer->update(['remember_token' => 'old-remember-token']);

        // Sesi aktif (saat ini) + sesi lain (device lain) di tabel sessions
        $this->actingAs($customer);
        $currentSessionId = session()->getId();
        DB::table('sessions')->insert([
            'id' => $currentSessionId,
            'user_id' => $customer->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Current',
            'payload' => base64_encode(serialize([])),
            'last_activity' => time(),
        ]);
        DB::table('sessions')->insert([
            'id' => 'other-device-session-id',
            'user_id' => $customer->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Other device',
            'payload' => base64_encode(serialize([])),
            'last_activity' => time(),
        ]);

        $this->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertTrue(Hash::check('new-secret-password', $customer->password));

        // `remember_token` adalah hidden attribute tapi Repositories/UserService
        // memang mengisi ulang nilainya (Str::random(60)) saat updatePassword —
        // kita assert di level DB agar tidak tergantung pada accessor.
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'remember_token' => $customer->remember_token,
        ]);
        $this->assertNotSame('old-remember-token', (string) DB::table('users')->where('id', $customer->id)->value('remember_token'));

        // Sesi aktif di test tidak selalu ditulis ke tabel sessions (array driver saat test),
        // jadi kita assert yang penting: sesi lain terhapus dan tidak ada lagi sesi device lain.
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-id', 'user_id' => $customer->id]);
        if (DB::table('sessions')->where('user_id', $customer->id)->exists()) {
            $this->assertTrue(
                DB::table('sessions')
                    ->where('user_id', $customer->id)
                    ->pluck('id')
                    ->contains($currentSessionId)
            );
        }
    }

    protected function makeUser(string $role, string $email = 'customer@example.com'): User
    {
        $u = User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
        $u->markEmailAsVerified();

        return $u;
    }
}
