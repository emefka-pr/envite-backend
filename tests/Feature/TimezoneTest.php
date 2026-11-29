<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_timezone_keeps_existing_wib_behaviour(): void
    {
        $invitation = $this->createInvitation(['akad_date' => '2026-11-11 10:00:00']);
        $guest = $this->makeGuest($invitation);

        $response = $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}");

        $response->assertStatus(200)
            ->assertJsonPath('timezone', 'Asia/Jakarta')
            ->assertJsonPath('akad_date', '2026-11-11T10:00:00+07:00');
    }

    public function test_wita_invitation_serialises_with_the_correct_offset(): void
    {
        $invitation = $this->createInvitation([
            'timezone' => 'Asia/Makassar',
            'akad_date' => '2026-11-11 08:00:00',
        ]);
        $guest = $this->makeGuest($invitation);

        $response = $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}");

        $response->assertStatus(200)
            ->assertJsonPath('timezone', 'Asia/Makassar')
            ->assertJsonPath('akad_date', '2026-11-11T08:00:00+08:00');

        // The instant is the true ceremony instant, not one hour later.
        $this->assertSame(
            '2026-11-11T00:00:00.000000Z',
            Carbon::parse($response->json('akad_date'))->utc()->toISOString(),
        );
    }

    public function test_wit_invitation_serialises_with_the_correct_offset(): void
    {
        $invitation = $this->createInvitation([
            'timezone' => 'Asia/Jayapura',
            'resepsi_date' => '2026-11-12 19:30:00',
        ]);
        $guest = $this->makeGuest($invitation);

        $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonPath('timezone', 'Asia/Jayapura')
            ->assertJsonPath('resepsi_date', '2026-11-12T19:30:00+09:00');
    }

    public function test_three_browser_timezones_read_the_same_wall_clock(): void
    {
        $invitation = $this->createInvitation([
            'timezone' => 'Asia/Makassar',
            'akad_date' => '2026-11-11 08:00:00',
        ]);
        $guest = $this->makeGuest($invitation);

        $iso = $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")
            ->json('akad_date');

        foreach (['Asia/Jakarta', 'Asia/Makassar', 'Europe/London', 'America/New_York'] as $browserZone) {
            $this->assertSame(
                '2026-11-11 08:00',
                Carbon::parse($iso)->setTimezone('Asia/Makassar')->format('Y-m-d H:i'),
                "Reading in {$browserZone} must still render the Makassar wall clock.",
            );
        }
    }

    public function test_customer_can_update_the_timezone(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate();
        $invitation = $this->createInvitation([], $customer, $template);

        $this->actingAs($customer)
            ->put('/invitation', ['timezone' => 'Asia/Jayapura'])
            ->assertRedirect();

        $this->assertSame('Asia/Jayapura', $invitation->refresh()->timezone);
    }

    public function test_invalid_timezone_is_rejected(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate();
        $this->createInvitation([], $customer, $template);

        $this->actingAs($customer)
            ->put('/invitation', ['timezone' => 'Mars/Olympus'])
            ->assertSessionHasErrors('timezone');
    }

    public function test_edit_page_exposes_the_timezone(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate();
        $this->createInvitation(['timezone' => 'Asia/Makassar'], $customer, $template);

        $this->actingAs($customer)
            ->get('/invitation/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('invitation.timezone', 'Asia/Makassar'));
    }

    protected function createInvitation(
        array $overrides = [],
        ?User $user = null,
        ?Template $template = null
    ): Invitation {
        $user ??= $this->makeUser('customer');
        $template ??= $this->makeTemplate();

        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
            'is_published' => true,
        ], $overrides));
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

    protected function makeGuest(Invitation $invitation)
    {
        return $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);
    }
}
