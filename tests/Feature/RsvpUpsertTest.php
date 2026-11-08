<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RsvpUpsertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('rsvp:ip:127.0.0.1');
    }

    public function test_second_submission_updates_the_existing_rsvp(): void
    {
        $invitation = $this->createInvitation();
        $guest = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'guests' => 2,
            'message' => 'Pertama',
        ])->assertStatus(201)
            ->assertJsonPath('updated', false);

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'tidak_hadir',
            'message' => 'Berubah pikiran',
        ])->assertStatus(200)
            ->assertJsonPath('updated', true);

        $this->assertDatabaseCount('rsvps', 1);

        $rsvp = $invitation->rsvps()->first();
        $this->assertSame('tidak_hadir', $rsvp->attendance);
        $this->assertSame('Berubah pikiran', $rsvp->message);
        $this->assertNull($rsvp->guests);
        $this->assertFalse($guest->refresh()->is_attending);
    }

    public function test_different_guests_still_get_their_own_rows(): void
    {
        $invitation = $this->createInvitation();
        $first = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);
        $second = $invitation->guests()->create(['name' => 'Budi', 'slug_code' => 'budi-token']);

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $first->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(201);

        $this->postJson("/api/invitations/{$invitation->slug}/rsvp", [
            'to' => $second->slug_code,
            'name' => 'Budi',
            'attendance' => 'ragu',
        ])->assertStatus(201);

        $this->assertDatabaseCount('rsvps', 2);
    }

    protected function createInvitation(): Invitation
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $template = Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
        ]);

        return Invitation::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
            'is_published' => true,
        ]);
    }
}
