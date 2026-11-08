<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * RSVP must identify the guest through their share token (`to` = slug_code),
 * never through the auto-increment `guest_id`.
 */
class RsvpGuestIdentificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('rsvp:ip:127.0.0.1');
    }

    public function test_rsvp_without_token_is_rejected(): void
    {
        $invitation = $this->createInvitation();
        $invitation->guests()->create(['name' => 'Budi', 'slug_code' => 'budi-secret']);

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(404);
    }

    public function test_guest_id_cannot_be_used_without_a_token(): void
    {
        $invitation = $this->createInvitation();
        $victim = $invitation->guests()->create([
            'name' => 'Budi',
            'slug_code' => 'budi-secret',
        ]);

        // No `to` token at all, only the predictable id.
        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'guest_id' => $victim->id,
            'name' => 'Penyerang',
            'attendance' => 'tidak_hadir',
        ])->assertStatus(404);

        $this->assertNull($victim->refresh()->is_attending);
        $this->assertDatabaseCount('rsvps', 0);
    }

    public function test_guest_id_in_payload_is_ignored_in_favour_of_the_token(): void
    {
        $invitation = $this->createInvitation();
        $victim = $invitation->guests()->create(['name' => 'Budi', 'slug_code' => 'budi-secret']);
        $attacker = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $attacker->slug_code,
            'guest_id' => $victim->id,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(201);

        // The RSVP is attached to the token owner, not the spoofed id.
        $this->assertDatabaseHas('rsvps', [
            'invitation_id' => $invitation->id,
            'guest_id' => $attacker->id,
        ]);
        $this->assertNull($victim->refresh()->is_attending);
        $this->assertTrue($attacker->refresh()->is_attending);
    }

    public function test_token_from_another_invitation_is_rejected(): void
    {
        $invitation = $this->createInvitation();

        $other = $this->createInvitation([
            'slug' => 'other-invite',
            'groom_name' => 'John',
            'bride_name' => 'Jane',
        ], 'other@example.com');
        $foreignGuest = $other->guests()->create([
            'name' => 'Tetangga',
            'slug_code' => 'foreign-token',
        ]);

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $foreignGuest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(404);

        $this->assertDatabaseCount('rsvps', 0);
    }

    public function test_valid_token_creates_an_rsvp(): void
    {
        $invitation = $this->createInvitation();
        $guest = $invitation->guests()->create(['name' => 'Budi', 'slug_code' => 'budi-token']);

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $guest->slug_code,
            'name' => 'Budi',
            'attendance' => 'hadir',
            'guests' => 2,
        ])->assertStatus(201);

        $this->assertDatabaseHas('rsvps', [
            'invitation_id' => $invitation->id,
            'guest_id' => $guest->id,
            'guests' => 2,
        ]);
    }

    protected function createInvitation(array $overrides = [], string $email = 'customer@example.com'): Invitation
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => $email,
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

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
