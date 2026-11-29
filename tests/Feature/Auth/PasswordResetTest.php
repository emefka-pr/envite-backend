<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('auth/forgot-password'));
    }

    public function test_reset_link_is_sent_for_a_registered_email(): void
    {
        Notification::fake();

        $user = $this->makeUser();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_response(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_reset_page_renders_with_the_token(): void
    {
        $this->get('/reset-password/some-token?email=user@example.com')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/reset-password')
                ->where('token', 'some-token')
                ->where('email', 'user@example.com'));
    }

    public function test_password_can_be_reset_end_to_end(): void
    {
        Notification::fake();

        $user = $this->makeUser();

        $this->post('/forgot-password', ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new-password', $user->refresh()->password));

        // The new password works for login.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'brand-new-password',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user->refresh());
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->post('/reset-password', [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('brand-new-password', $user->refresh()->password));
    }

    public function test_mismatched_confirmation_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->post('/reset-password', [
            'token' => 'whatever',
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');
    }

    public function test_too_short_password_is_rejected_on_reset(): void
    {
        $user = $this->makeUser();

        $this->post('/reset-password', [
            'token' => 'whatever',
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    protected function makeUser(): User
    {
        $u = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);
        $u->markEmailAsVerified();

        return $u;
    }
}
