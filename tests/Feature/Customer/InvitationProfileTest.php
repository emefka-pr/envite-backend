<?php

namespace Tests\Feature\Customer;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_page_exposes_parents_and_venue(): void
    {
        $customer = $this->makeUser();
        $this->makeInvitation($customer, [
            'groom_parents' => 'Putra dari Bapak Ahmad & Ibu Siti',
            'bride_parents' => 'Putri dari Bapak Budi & Ibu Ani',
            'venue_name' => 'Gedung Graha',
        ]);

        $this->actingAs($customer)
            ->get('/invitation/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('invitation.groom_parents', 'Putra dari Bapak Ahmad & Ibu Siti')
                ->where('invitation.bride_parents', 'Putri dari Bapak Budi & Ibu Ani')
                ->where('invitation.venue_name', 'Gedung Graha'));
    }

    public function test_customer_can_save_parents_and_venue(): void
    {
        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);

        $this->actingAs($customer)->put('/invitation', [
            'groom_parents' => 'Putra dari Bapak Ahmad',
            'bride_parents' => 'Putri dari Ibu Ani',
            'venue_name' => 'Gedung Serbaguna',
        ])->assertRedirect();

        $invitation->refresh();

        $this->assertSame('Putra dari Bapak Ahmad', $invitation->groom_parents);
        $this->assertSame('Putri dari Ibu Ani', $invitation->bride_parents);
        $this->assertSame('Gedung Serbaguna', $invitation->venue_name);
    }

    public function test_public_api_exposes_the_new_fields(): void
    {
        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer, [
            'groom_parents' => 'Putra dari Bapak Ahmad',
            'bride_parents' => 'Putri dari Ibu Ani',
            'venue_name' => 'Gedung Serbaguna',
            'is_published' => true,
        ]);
        $guest = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")
            ->assertOk()
            ->assertJsonPath('groom_parents', 'Putra dari Bapak Ahmad')
            ->assertJsonPath('bride_parents', 'Putri dari Ibu Ani')
            ->assertJsonPath('venue_name', 'Gedung Serbaguna');
    }

    public function test_parents_default_to_null(): void
    {
        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);
        $guest = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);
        $invitation->update(['is_published' => true]);

        $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")
            ->assertOk()
            ->assertJsonPath('groom_parents', null)
            ->assertJsonPath('bride_parents', null)
            ->assertJsonPath('venue_name', null);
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

    protected function makeInvitation(User $user, array $overrides = []): Invitation
    {
        $template = Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
        ]);

        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ], $overrides));
    }
}
