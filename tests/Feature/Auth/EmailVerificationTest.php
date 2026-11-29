<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_redirects_to_verification_notice_and_sends_notification(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'phone' => '08123456789',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_newly_registered_user_cannot_access_dashboard_until_verified(): void
    {
        $user = $this->makeUser(emailVerified: false);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_newly_registered_admin_cannot_access_admin_panel_until_verified(): void
    {
        $admin = $this->makeUser(role: 'admin', emailVerified: false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_user_can_verify_email_with_signed_url(): void
    {
        $user = $this->makeUser(emailVerified: false);

        $url = URL::signedRoute('verification.verify', [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verify_with_wrong_hash_fails(): void
    {
        $user = $this->makeUser(emailVerified: false);

        $url = URL::signedRoute('verification.verify', [
            'id' => $user->id,
            'hash' => sha1('other@example.com'),
        ]);

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_user_can_view_verification_notice(): void
    {
        $user = $this->makeUser(emailVerified: false);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('auth/verify-email'));
    }

    public function test_user_can_resend_verification_email(): void
    {
        Notification::fake();

        $user = $this->makeUser(emailVerified: false);

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('success');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_user_is_redirected_away_from_verification_notice(): void
    {
        $user = $this->makeUser(emailVerified: true);

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_verified_user_can_access_dashboard_normally(): void
    {
        $user = $this->makeUser(emailVerified: true, role: 'customer');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_guest_cannot_access_verification_routes(): void
    {
        $this->get(route('verification.notice'))->assertRedirect(route('login'));
        $this->post(route('verification.send'))->assertRedirect(route('login'));
    }

    protected function makeUser(bool $emailVerified = true, string $role = 'customer'): User
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test-'.uniqid().'@example.com',
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);

        if ($emailVerified) {
            $user->markEmailAsVerified();
        }

        return $user;
    }
}
