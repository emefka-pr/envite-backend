<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RsvpModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hidden_wish_disappears_from_the_public_guestbook(): void
    {
        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);
        $guest = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $rsvp = $invitation->rsvps()->create([
            'guest_id' => $guest->id,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'message' => 'Ucapan yang akan disembunyikan',
        ]);

        $this->getJson("/api/invitations/{$invitation->slug}/wishes?to={$guest->slug_code}")
            ->assertOk()
            ->assertJsonCount(1, 'wishes');

        $this->actingAs($customer)
            ->put("/invitation/rsvps/{$rsvp->id}/hidden", ['is_hidden' => true])
            ->assertRedirect();

        $this->getJson("/api/invitations/{$invitation->slug}/wishes?to={$guest->slug_code}")
            ->assertOk()
            ->assertJsonCount(0, 'wishes');
    }

    public function test_hidden_rsvp_still_counts_in_statistics(): void
    {
        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);
        $guest = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $rsvp = $invitation->rsvps()->create([
            'guest_id' => $guest->id,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'guests' => 2,
            'message' => 'Disembunyikan tapi tetap dihitung',
        ]);

        $this->actingAs($customer)->put("/invitation/rsvps/{$rsvp->id}/hidden", ['is_hidden' => true]);

        $this->actingAs($customer)
            ->get('/invitation/rsvps')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('summary.total', 1)
                ->where('summary.hadir', 1)
                ->where('summary.attending_guests', 2));
    }

    public function test_customer_cannot_hide_another_invitations_wish(): void
    {
        $owner = $this->makeUser('owner@example.com');
        $intruder = $this->makeUser('intruder@example.com');

        $ownInvitation = $this->makeInvitation($owner);
        $otherInvitation = $this->makeInvitation($intruder, [
            'slug' => 'other-invite',
            'groom_name' => 'Agus',
            'bride_name' => 'Dewi',
        ]);

        $rsvp = $otherInvitation->rsvps()->create([
            'name' => 'Tamu',
            'attendance' => 'hadir',
            'message' => 'Ucapan pemilik lain',
        ]);

        $this->actingAs($owner)
            ->put("/invitation/rsvps/{$rsvp->id}/hidden", ['is_hidden' => true])
            ->assertNotFound();

        $this->assertFalse($rsvp->refresh()->is_hidden);
        $this->assertNotNull($ownInvitation);
    }

    public function test_admin_can_hide_a_wish_from_the_invitation_detail(): void
    {
        $admin = $this->makeUser('admin@example.com', 'admin');
        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);

        $rsvp = $invitation->rsvps()->create([
            'name' => 'Tamu',
            'attendance' => 'hadir',
            'message' => 'Ucapan tidak sopan',
        ]);

        $this->actingAs($admin)
            ->put("/admin/invitations/{$invitation->id}/rsvps/{$rsvp->id}/hidden", ['is_hidden' => true])
            ->assertRedirect();

        $this->assertTrue($rsvp->refresh()->is_hidden);
    }

    public function test_toggle_back_restores_the_wish(): void
    {
        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);
        $guest = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $rsvp = $invitation->rsvps()->create([
            'guest_id' => $guest->id,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'message' => 'Muncul lagi',
        ]);

        $this->actingAs($customer)->put("/invitation/rsvps/{$rsvp->id}/hidden", ['is_hidden' => true]);
        $this->actingAs($customer)->put("/invitation/rsvps/{$rsvp->id}/hidden", ['is_hidden' => false]);

        $this->getJson("/api/invitations/{$invitation->slug}/wishes?to={$guest->slug_code}")
            ->assertOk()
            ->assertJsonCount(1, 'wishes');
    }

    protected function makeUser(string $email = 'customer@example.com', string $role = 'customer'): User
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

    protected function makeInvitation(User $user, array $overrides = []): Invitation
    {
        $template = Template::firstOrCreate(
            ['slug' => 'classic-elegant'],
            [
                'name' => 'Classic Elegant',
                'component_slug' => 'classic-elegant',
                'status' => 'active',
            ]
        );

        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
            'is_published' => true,
        ], $overrides));
    }
}
