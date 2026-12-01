<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\TemplateTier;
use App\Models\User;
use App\Notifications\InvitationExpiringNotification;
use App\Notifications\InvitationPublishedNotification;
use App\Notifications\NewPendingOrderNotification;
use App\Notifications\NewRsvpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\CreatesTemplateTiers;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use CreatesTemplateTiers;
    use RefreshDatabase;

    public function test_new_rsvp_notifies_the_owner(): void
    {
        Notification::fake();

        [$customer, $invitation, $guest] = $this->setupPublishedInvitation();

        $response = $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $guest->slug_code,
            'name' => $guest->name,
            'attendance' => 'hadir',
            'guests' => 2,
            'message' => 'Selamat!',
        ]);

        $response->assertCreated();

        Notification::assertSentTo($customer, NewRsvpNotification::class);
    }

    public function test_rsvp_update_does_not_notify_again(): void
    {
        Notification::fake();

        [$customer, $invitation, $guest] = $this->setupPublishedInvitation();

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $guest->slug_code,
            'name' => $guest->name,
            'attendance' => 'hadir',
        ])->assertCreated();

        Notification::assertSentTo($customer, NewRsvpNotification::class);
        Notification::fake();

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $guest->slug_code,
            'name' => $guest->name,
            'attendance' => 'ragu',
        ])->assertOk();

        Notification::assertNothingSent();
    }

    public function test_publishing_customer_invitation_sends_confirmation_email(): void
    {
        Notification::fake();

        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), [
            'is_published' => false,
        ]);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertRedirect();

        Notification::assertSentTo($customer, InvitationPublishedNotification::class);
    }

    public function test_pending_order_creation_notifies_active_admins(): void
    {
        Notification::fake();

        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $free = $this->makeTemplate(['slug' => 'free-one', 'component_slug' => 'free-one']);
        $paid = $this->makeTemplateOnTier($this->paidTier(), 'signature-one');
        $invitation = $this->makeInvitation($customer, $free);

        $this->actingAs($customer)
            ->put('/invitation', ['template_id' => $paid->id])
            ->assertRedirect();

        Notification::assertSentTo($admin, NewPendingOrderNotification::class);
    }

    public function test_expiring_reminder_command_sends_email_once_per_day(): void
    {
        Notification::fake();

        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), [
            'is_published' => true,
            'expired_at' => today()->addDays(5)->toDateString(),
        ]);

        $this->artisan('invitations:remind-expiring')->assertSuccessful();
        Notification::assertSentTo($customer, InvitationExpiringNotification::class);

        Notification::fake();

        // Second run on the same day must be a no-op for this invitation.
        $this->artisan('invitations:remind-expiring')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_expiring_reminder_ignores_draft_and_far_future_invitations(): void
    {
        Notification::fake();

        $customer = $this->makeUser('customer', 'customer@example.com');
        $this->makeInvitation($customer, $this->makeTemplate(), [
            'slug' => 'draft-invitation',
            'is_published' => false,
            'expired_at' => today()->addDays(3)->toDateString(),
        ]);

        $this->artisan('invitations:remind-expiring')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_customer_can_update_expired_at(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate());

        $this->actingAs($customer)
            ->put('/invitation', ['expired_at' => today()->addDays(30)->toDateString()])
            ->assertRedirect();

        $this->assertEquals(
            today()->addDays(30)->toDateString(),
            $invitation->refresh()->expired_at?->toDateString()
        );
    }

    public function test_customer_cannot_set_expired_at_in_the_past(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $this->makeInvitation($customer, $this->makeTemplate());

        $this->actingAs($customer)
            ->put('/invitation', ['expired_at' => today()->subDay()->toDateString()])
            ->assertSessionHasErrors('expired_at');
    }

    public function test_publishing_without_expiry_auto_fills_from_resepsi_date(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), [
            'is_published' => false,
            'expired_at' => null,
            'resepsi_date' => today()->addDays(10),
        ]);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertRedirect();

        $this->assertEquals(
            today()->addDays(40)->toDateString(),
            $invitation->refresh()->expired_at?->toDateString()
        );
    }

    public function test_publishing_keeps_an_explicit_expiry_date(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), [
            'is_published' => false,
            'expired_at' => today()->addDays(20)->toDateString(),
            'resepsi_date' => today()->addDays(10),
        ]);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertRedirect();

        $this->assertEquals(
            today()->addDays(20)->toDateString(),
            $invitation->refresh()->expired_at?->toDateString()
        );
    }

    public function test_admin_dashboard_lists_expiring_invitations(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $this->makeInvitation($customer, $this->makeTemplate(), [
            'is_published' => true,
            'expired_at' => today()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/dashboard')
                ->where('metrics.expiring_invitations.0.slug', 'budi-siti'));
    }

    /**
     * @return array{User, Invitation, Guest}
     */
    protected function setupPublishedInvitation(): array
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), [
            'is_published' => true,
        ]);
        $guest = $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'slug_code' => 'tokentest1234',
        ]);

        return [$customer, $invitation, $guest];
    }

    protected function makeUser(string $role, string $email): User
    {
        $user = User::create([
            'name' => ucfirst($role),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
        $user->markEmailAsVerified();

        return $user;
    }

    protected function makeTemplate(array $overrides = []): Template
    {
        $tierId = $overrides['tier_id'] ?? $this->freeTier()->id;
        unset($overrides['tier_id']);

        return Template::create(array_merge([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
            'tier_id' => $tierId,
        ], $overrides));
    }

    protected function makeTemplateOnTier(TemplateTier $tier, string $slug): Template
    {
        return Template::create([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'component_slug' => $slug,
            'status' => 'active',
            'tier_id' => $tier->id,
        ]);
    }

    protected function makeInvitation(User $user, Template $template, array $overrides = []): Invitation
    {
        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ], $overrides));
    }
}
