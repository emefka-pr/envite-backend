<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('rsvp:ip:127.0.0.1');
    }

    public function test_show_published_invitation_returns_safe_fields_with_valid_token(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $response = $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'slug',
                'groom_name',
                'bride_name',
                'groom_nickname',
                'bride_nickname',
                'akad_date',
                'akad_location',
                'resepsi_date',
                'resepsi_location',
                'location_map_url',
                'cover_image',
                'gallery',
                'story',
                'music_url',
                'gift_accounts',
                'gift_address',
                'template' => ['slug', 'component_slug'],
            ]);

        $response->assertJsonMissingPath('user_id')
            ->assertJsonMissingPath('view_count')
            ->assertJsonMissingPath('id');
    }

    public function test_show_without_token_returns_404(): void
    {
        $this->createInvitation();

        $this->getJson('/api/invitations/budi-siti')->assertStatus(404);
    }

    public function test_show_returns_dates_with_the_invitation_offset(): void
    {
        $this->createInvitation([
            'akad_date' => '2026-11-11 10:00:00',
            'resepsi_date' => '2026-11-12 19:30:00',
        ]);
        $guest = $this->makeGuest();

        $response = $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}");

        $response->assertStatus(200);

        // Serialised as ISO 8601 with the invitation's own offset (WIB +07:00),
        // so any browser can render the exact instant the customer typed.
        $this->assertSame('2026-11-11T10:00:00+07:00', $response->json('akad_date'));
        $this->assertSame('2026-11-12T19:30:00+07:00', $response->json('resepsi_date'));

        $this->assertSame(
            '2026-11-11 10:00',
            Carbon::parse($response->json('akad_date'))->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'),
        );
    }

    public function test_show_with_invalid_token_returns_404(): void
    {
        $this->createInvitation();

        $this->getJson('/api/invitations/budi-siti?to=invalid-token')->assertStatus(404);
    }

    public function test_show_unpublished_invitation_returns_404(): void
    {
        $this->createInvitation(['is_published' => false]);

        $this->getJson('/api/invitations/budi-siti')->assertStatus(404);
    }

    public function test_expired_invitation_is_not_publicly_visible(): void
    {
        $this->createInvitation(['expired_at' => today()->subDay()]);
        $guest = $this->makeGuest();

        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")->assertStatus(404);
        $this->getJson("/api/invitations/budi-siti/guest/{$guest->slug_code}")->assertStatus(404);
        $this->getJson("/api/invitations/budi-siti/wishes?to={$guest->slug_code}")->assertStatus(404);

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(404);
    }

    public function test_invitation_is_still_visible_on_its_expiry_date(): void
    {
        $this->createInvitation(['expired_at' => today()]);
        $guest = $this->makeGuest();

        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")->assertStatus(200);
    }

    public function test_invitation_without_expiry_never_expires(): void
    {
        $this->createInvitation(['expired_at' => null]);
        $guest = $this->makeGuest();

        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")->assertStatus(200);
    }

    public function test_show_nonexistent_invitation_returns_404(): void
    {
        $this->getJson('/api/invitations/does-not-exist')->assertStatus(404);
    }

    public function test_show_does_not_increment_view_count(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->getJson('/api/invitations/budi-siti')->assertStatus(404);
        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")->assertStatus(200);
        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")->assertStatus(200);

        // Page loads (refreshes, link-preview crawlers) are not opens; only the
        // envelope beacon counts, and it counts distinct guests.
        $this->assertSame(0, Invitation::where('slug', 'budi-siti')->first()->view_count);
    }

    public function test_rsvp_success_links_guest_and_updates_attendance(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $response = $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'message' => 'Selamat menempuh hidup baru!',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('rsvps', [
            'invitation_id' => Invitation::where('slug', 'budi-siti')->first()->id,
            'guest_id' => $guest->id,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ]);

        $this->assertDatabaseHas('guests', [
            'id' => $guest->id,
            'is_attending' => true,
        ]);
    }

    public function test_rsvp_persists_guest_count_for_attending_guests(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'guests' => 3,
        ])->assertStatus(201);

        $this->assertDatabaseHas('rsvps', [
            'guest_id' => $guest->id,
            'attendance' => 'hadir',
            'guests' => 3,
        ]);
    }

    public function test_rsvp_ignores_guest_count_when_not_attending(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'tidak_hadir',
            'guests' => 4,
        ])->assertStatus(201);

        $this->assertDatabaseHas('rsvps', [
            'guest_id' => $guest->id,
            'attendance' => 'tidak_hadir',
            'guests' => null,
        ]);
    }

    public function test_rsvp_rejects_invalid_guest_count(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'guests' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('guests');

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'guests' => 21,
        ])->assertStatus(422)->assertJsonValidationErrors('guests');
    }

    public function test_rsvp_with_guest_not_belonging_to_invitation_returns_422(): void
    {
        $this->createInvitation();
        $otherUser = User::create([
            'name' => 'Other Customer',
            'email' => 'other@example.com',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);
        $otherTemplate = Template::create([
            'name' => 'Rustic',
            'slug' => 'rustic',
            'component_slug' => 'rustic',
            'status' => 'active',
        ]);
        $otherInvitation = Invitation::create([
            'user_id' => $otherUser->id,
            'template_id' => $otherTemplate->id,
            'slug' => 'another-invite',
            'groom_name' => 'John',
            'bride_name' => 'Jane',
            'is_published' => true,
        ]);
        $otherGuest = $otherInvitation->guests()->create([
            'name' => 'Someone',
            'slug_code' => 'other-guest',
        ]);

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $otherGuest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(404);
    }

    public function test_rsvp_without_a_token_is_rejected(): void
    {
        $this->createInvitation();

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'name' => 'Tamu Tanpa Link',
            'attendance' => 'hadir',
            'guests' => 2,
        ])->assertStatus(404);

        $this->assertDatabaseCount('rsvps', 0);
    }

    public function test_rsvp_with_invalid_attendance_returns_422(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'mungkin',
        ])->assertStatus(422);
    }

    public function test_rsvp_rate_limited_after_5_requests(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/invitations/budi-siti/rsvp', [
                'to' => $guest->slug_code,
                'name' => "Andi {$i}",
                'attendance' => 'hadir',
            ])->assertSuccessful();
        }

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(429);
    }

    public function test_two_guests_on_the_same_ip_do_not_block_each_other(): void
    {
        $this->createInvitation();
        $first = $this->makeGuest(['name' => 'Andi', 'slug_code' => 'andi-token']);
        $second = $this->makeGuest(['name' => 'Budi', 'slug_code' => 'budi-token']);

        // Exhaust this IP's budget for the first guest (5/min per token).
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/invitations/budi-siti/rsvp', [
                'to' => $first->slug_code,
                'name' => 'Andi',
                'attendance' => 'hadir',
            ]);
        }

        // Same IP, different token: still allowed.
        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $second->slug_code,
            'name' => 'Budi',
            'attendance' => 'hadir',
        ])->assertSuccessful();
    }

    public function test_show_guest_by_code(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->getJson("/api/invitations/budi-siti/guest/{$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonPath('guest.name', 'Andi')
            ->assertJsonPath('guest.is_attending', null)
            ->assertJsonMissingPath('guest.invitation_id')
            ->assertJsonMissingPath('guest.created_at');
    }

    public function test_show_guest_not_found_returns_404(): void
    {
        $this->createInvitation();

        $this->getJson('/api/invitations/budi-siti/guest/no-such-code')->assertStatus(404);
    }

    public function test_wishes_returns_persisted_messages_with_valid_token(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'message' => 'Barakallahu lakuma wa baraka alaikuma.',
        ])->assertStatus(201);

        $response = $this->getJson("/api/invitations/budi-siti/wishes?to={$guest->slug_code}");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'wishes')
            ->assertJsonPath('wishes.0.name', 'Andi')
            ->assertJsonPath('wishes.0.message', 'Barakallahu lakuma wa baraka alaikuma.')
            ->assertJsonPath('wishes.0.attendance', 'hadir');

        // Never leak private columns.
        $response->assertJsonMissingPath('wishes.0.guest_id')
            ->assertJsonMissingPath('wishes.0.invitation_id');
    }

    public function test_wishes_excludes_empty_messages(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'to' => $guest->slug_code,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(201);

        $this->getJson("/api/invitations/budi-siti/wishes?to={$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonCount(0, 'wishes');
    }

    public function test_wishes_without_token_returns_404(): void
    {
        $this->createInvitation();

        $this->getJson('/api/invitations/budi-siti/wishes')->assertStatus(404);
    }

    public function test_wishes_for_unpublished_invitation_returns_404(): void
    {
        $this->createInvitation(['is_published' => false]);
        $guest = $this->makeGuest();

        $this->getJson("/api/invitations/budi-siti/wishes?to={$guest->slug_code}")->assertStatus(404);
    }

    public function test_show_exposes_gift_accounts_and_address(): void
    {
        $this->createInvitation([
            'gift_accounts' => [
                [
                    'type' => 'bank',
                    'label' => 'Mempelai Pria',
                    'bank_name' => 'BCA',
                    'account_number' => '1234567890',
                    'account_holder' => 'Budi Santoso',
                ],
            ],
            'gift_address' => 'Jl. Merdeka No. 10, Bandung',
        ]);
        $guest = $this->makeGuest();

        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonPath('gift_accounts.0.bank_name', 'BCA')
            ->assertJsonPath('gift_accounts.0.account_number', '1234567890')
            ->assertJsonPath('gift_address', 'Jl. Merdeka No. 10, Bandung');
    }

    public function test_show_returns_empty_gift_accounts_when_not_configured(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonPath('gift_accounts', [])
            ->assertJsonPath('gift_address', null);
    }

    public function test_show_exposes_couple_photos(): void
    {
        $this->createInvitation([
            'groom_photo' => 'invitations/couple/groom.webp',
            'bride_photo' => 'invitations/couple/bride.webp',
        ]);
        $guest = $this->makeGuest();

        $response = $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}");

        $response->assertStatus(200)
            ->assertJsonStructure(['groom_photo', 'bride_photo'])
            ->assertJsonPath('groom_photo', 'http://localhost:8000/storage/invitations/couple/groom.webp')
            ->assertJsonPath('bride_photo', 'http://localhost:8000/storage/invitations/couple/bride.webp');
    }

    public function test_show_returns_null_couple_photos_when_not_uploaded(): void
    {
        $this->createInvitation();
        $guest = $this->makeGuest();

        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonPath('groom_photo', null)
            ->assertJsonPath('bride_photo', null);
    }

    protected function createInvitation(array $overrides = []): void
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

        Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi Santoso',
            'bride_name' => 'Siti Rahayu',
            'groom_nickname' => 'Budi',
            'bride_nickname' => 'Siti',
            'akad_date' => now()->addMonth(),
            'akad_location' => 'Masjid Agung Bandung',
            'resepsi_date' => now()->addMonth()->addDay(),
            'resepsi_location' => 'Hotel Grand Bandung',
            'is_published' => true,
        ], $overrides));
    }

    protected function makeGuest(array $overrides = []): Guest
    {
        return Guest::create(array_merge([
            'invitation_id' => Invitation::where('slug', 'budi-siti')->first()->id,
            'name' => 'Andi',
            'slug_code' => 'andi-1234',
        ], $overrides));
    }
}
