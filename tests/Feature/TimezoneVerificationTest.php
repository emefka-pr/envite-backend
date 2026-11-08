<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Verification baseline for R3.
 *
 * Before R3.2 the timezone was hardcoded to Asia/Jakarta, so a WITA/WIT
 * wedding shifted by 1–2 hours. These tests now lock the fixed behaviour:
 * every invitation serialises its wall clock with its own UTC offset.
 */
class TimezoneVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_wita_wall_clock_keeps_its_own_offset(): void
    {
        // A WITA wedding: ceremony starts 08:00 in Makassar (UTC+8).
        $invitation = $this->createInvitation([
            'timezone' => 'Asia/Makassar',
            'akad_date' => '2026-11-11 08:00:00',
        ]);
        $guest = $this->makeGuest($invitation);

        $response = $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}");
        $response->assertStatus(200);

        $serialized = $response->json('akad_date');

        // The wall clock travels with the +08:00 offset.
        $this->assertSame('2026-11-11T08:00:00+08:00', $serialized);

        // Read in the wedding zone it is 08:00 …
        $this->assertSame(
            '2026-11-11 08:00',
            Carbon::parse($serialized)->setTimezone('Asia/Makassar')->format('Y-m-d H:i'),
        );

        // … and the underlying instant is 00:00Z, not 01:00Z as before the fix.
        $this->assertSame(
            '2026-11-11T00:00:00.000000Z',
            Carbon::parse($serialized)->utc()->toISOString(),
        );
    }

    public function test_invitation_now_has_a_timezone(): void
    {
        $invitation = $this->createInvitation();

        $this->assertSame('Asia/Jakarta', $invitation->refresh()->timezone);
    }

    protected function createInvitation(array $overrides = []): Invitation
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

        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
            'is_published' => true,
        ], $overrides));
    }

    protected function makeGuest(Invitation $invitation)
    {
        return $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);
    }
}
