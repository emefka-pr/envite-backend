<?php

namespace Tests\Feature\Customer;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/invitation/guests')->assertRedirect(route('login'));
    }

    public function test_customer_without_invitation_gets_404(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->get('/invitation/guests')->assertStatus(404);
    }

    public function test_customer_can_view_guests_page_with_share_links(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);
        $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'slug_code' => 'abc-token-123',
        ]);

        $this->actingAs($customer)
            ->get('/invitation/guests')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/guests')
                ->where('invitation.slug', $invitation->slug)
                ->where('guests.0.name', 'Ahmad Fauzi')
                ->where('guests.0.share_link', "http://localhost:4321/{$invitation->slug}?to=abc-token-123"));
    }

    public function test_customer_can_add_guest(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->post('/invitation/guests', [
            'name' => 'Dewi Lestari',
        ])->assertRedirect();

        $this->assertDatabaseHas('guests', [
            'invitation_id' => Invitation::where('user_id', $customer->id)->first()->id,
            'name' => 'Dewi Lestari',
        ]);
    }

    public function test_adding_guest_generates_unique_slug_code(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->post('/invitation/guests', ['name' => 'Tamu A']);
        $this->actingAs($customer)->post('/invitation/guests', ['name' => 'Tamu B']);

        $codes = Guest::pluck('slug_code')->all();
        $this->assertCount(2, $codes);
        $this->assertSame($codes, array_unique($codes));
    }

    public function test_adding_guest_requires_name(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->post('/invitation/guests', [
            'name' => '',
        ])->assertSessionHasErrors('name');
    }

    public function test_customer_can_delete_own_guest(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);
        $guest = $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'slug_code' => 'abc-token-123',
        ]);

        $this->actingAs($customer)->delete("/invitation/guests/{$guest->id}")->assertRedirect();

        $this->assertDatabaseMissing('guests', ['id' => $guest->id]);
    }

    public function test_customer_cannot_delete_another_customers_guest(): void
    {
        $owner = $this->makeUser('customer', 'owner@example.com');
        $other = $this->makeUser('customer', 'other@example.com');
        $invitation = $this->makeInvitationFor($owner);
        $guest = $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'slug_code' => 'abc-token-123',
        ]);

        $this->actingAs($other)->delete("/invitation/guests/{$guest->id}")->assertStatus(404);

        $this->assertDatabaseHas('guests', ['id' => $guest->id]);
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

    protected function makeTemplate(): Template
    {
        return Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
        ]);
    }

    protected function makeInvitationFor(User $user): Invitation
    {
        return Invitation::create([
            'user_id' => $user->id,
            'template_id' => $this->makeTemplate()->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
            'is_published' => true,
        ]);
    }
}
