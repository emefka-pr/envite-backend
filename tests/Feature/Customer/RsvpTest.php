<?php

namespace Tests\Feature\Customer;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RsvpTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/invitation/rsvps')->assertRedirect(route('login'));
    }

    public function test_admin_cannot_access_customer_rsvp_page(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');

        $this->actingAs($admin)->get('/invitation/rsvps')->assertForbidden();
    }

    public function test_customer_without_invitation_gets_404(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->get('/invitation/rsvps')->assertNotFound();
    }

    public function test_customer_sees_own_rsvps_and_summary(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);

        $invitation->rsvps()->create([
            'name' => 'Andi',
            'attendance' => 'hadir',
            'guests' => 3,
            'message' => 'Barakallahu lakuma.',
        ]);
        $invitation->rsvps()->create([
            'name' => 'Budi',
            'attendance' => 'tidak_hadir',
            'message' => 'Maaf tidak bisa hadir.',
        ]);
        $invitation->rsvps()->create([
            'name' => 'Citra',
            'attendance' => 'ragu',
        ]);

        $this->actingAs($customer)
            ->get('/invitation/rsvps')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/rsvps')
                ->where('invitation.slug', 'budi-siti')
                ->where('summary.total', 3)
                ->where('summary.hadir', 1)
                ->where('summary.tidak_hadir', 1)
                ->where('summary.ragu', 1)
                ->where('summary.attending_guests', 3)
                ->has('rsvps.data', 3));
    }

    public function test_customer_can_filter_rsvps_by_attendance(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);

        $invitation->rsvps()->create(['name' => 'Andi', 'attendance' => 'hadir']);
        $invitation->rsvps()->create(['name' => 'Budi', 'attendance' => 'tidak_hadir']);

        $this->actingAs($customer)
            ->get('/invitation/rsvps?attendance=hadir')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filter', 'hadir')
                ->has('rsvps.data', 1)
                ->where('rsvps.data.0.name', 'Andi'));
    }

    public function test_invalid_filter_is_ignored(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);

        $invitation->rsvps()->create(['name' => 'Andi', 'attendance' => 'hadir']);
        $invitation->rsvps()->create(['name' => 'Budi', 'attendance' => 'tidak_hadir']);

        $this->actingAs($customer)
            ->get('/invitation/rsvps?attendance=whatever')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filter', null)
                ->has('rsvps.data', 2));
    }

    public function test_customer_cannot_see_another_customers_rsvps(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $other = $this->makeUser('customer', 'other@example.com');
        $template = $this->makeTemplate();

        $ownInvitation = $this->makeInvitationFor($customer, [], $template);
        $otherInvitation = $this->makeInvitationFor($other, [
            'slug' => 'agus-dewi',
            'groom_name' => 'Agus',
            'bride_name' => 'Dewi',
        ], $template);

        $ownInvitation->rsvps()->create(['name' => 'RSVP Sendiri', 'attendance' => 'hadir']);
        $otherInvitation->rsvps()->create(['name' => 'RSVP Orang Lain', 'attendance' => 'hadir']);

        $this->actingAs($customer)
            ->get('/invitation/rsvps')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('rsvps.data', 1)
                ->where('rsvps.data.0.name', 'RSVP Sendiri'));
    }

    public function test_attending_guest_total_defaults_to_one_per_rsvp(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);

        $invitation->rsvps()->create(['name' => 'A', 'attendance' => 'hadir', 'guests' => 4]);
        $invitation->rsvps()->create(['name' => 'B', 'attendance' => 'hadir', 'guests' => null]);

        $this->actingAs($customer)
            ->get('/invitation/rsvps')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('summary.attending_guests', 5));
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

    protected function makeInvitationFor(User $user, array $overrides = [], ?Template $template = null): Invitation
    {
        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template?->id ?? $this->makeTemplate()->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ], $overrides));
    }
}
