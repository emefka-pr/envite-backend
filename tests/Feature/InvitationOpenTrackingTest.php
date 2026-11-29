<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationOpenTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_load_no_longer_increments_view_count(): void
    {
        $invitation = $this->createInvitation();
        $guest = $this->makeGuest($invitation);

        $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")->assertOk();
        $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")->assertOk();

        $this->assertSame(0, $invitation->refresh()->view_count);
    }

    public function test_envelope_beacon_records_the_open(): void
    {
        $invitation = $this->createInvitation();
        $guest = $this->makeGuest($invitation);

        $this->postJson("/api/invitations/{$invitation->slug}/opened", ['to' => $guest->slug_code])
            ->assertOk()
            ->assertJsonPath('opened', true)
            ->assertJsonPath('open_count', 1);

        $guest->refresh();
        $this->assertNotNull($guest->first_opened_at);
        $this->assertSame(1, $guest->open_count);
        $this->assertSame(1, $invitation->refresh()->view_count);
    }

    public function test_view_count_counts_distinct_guests_not_refreshes(): void
    {
        $invitation = $this->createInvitation();
        $first = $this->makeGuest($invitation);
        $second = $invitation->guests()->create(['name' => 'Budi', 'slug_code' => 'budi-token']);

        // Same guest opens three times.
        foreach (range(1, 3) as $i) {
            $this->postJson("/api/invitations/{$invitation->slug}/opened", ['to' => $first->slug_code]);
        }

        $this->assertSame(3, $first->refresh()->open_count);
        $this->assertSame(1, $invitation->refresh()->view_count);

        // A second guest raises the unique counter.
        $this->postJson("/api/invitations/{$invitation->slug}/opened", ['to' => $second->slug_code]);

        $this->assertSame(2, $invitation->refresh()->view_count);
    }

    public function test_beacon_requires_a_valid_token(): void
    {
        $invitation = $this->createInvitation();

        $this->postJson("/api/invitations/{$invitation->slug}/opened")->assertStatus(404);
        $this->postJson("/api/invitations/{$invitation->slug}/opened", ['to' => 'wrong'])->assertStatus(404);

        $this->assertSame(0, $invitation->refresh()->view_count);
    }

    public function test_beacon_rejected_for_unpublished_invitation(): void
    {
        $invitation = $this->createInvitation(['is_published' => false]);
        $guest = $this->makeGuest($invitation);

        $this->postJson("/api/invitations/{$invitation->slug}/opened", ['to' => $guest->slug_code])
            ->assertStatus(404);
    }

    public function test_guests_page_exposes_open_status_and_filter_data(): void
    {
        $customer = $this->createCustomer();
        $invitation = $this->createInvitation([], $customer);
        $opened = $invitation->guests()->create([
            'name' => 'Andi',
            'slug_code' => 'andi-token',
            'first_opened_at' => now(),
            'open_count' => 2,
        ]);
        $invitation->guests()->create(['name' => 'Budi', 'slug_code' => 'budi-token']);

        $this->actingAs($customer)
            ->get('/invitation/guests')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('guests', 2)
                ->where('guests.0.name', $opened->name)
                ->where('guests.0.has_opened', true)
                ->where('guests.1.has_opened', false));
    }

    protected function createCustomer(): User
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

    protected function createInvitation(array $overrides = [], ?User $user = null): Invitation
    {
        $user ??= $this->createCustomer();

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

    protected function makeGuest(Invitation $invitation): Guest
    {
        return $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);
    }
}
