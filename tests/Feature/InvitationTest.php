<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('rsvp:127.0.0.1');
    }

    public function test_show_published_invitation_returns_safe_fields(): void
    {
        $this->createInvitation();

        $response = $this->getJson('/api/invitations/budi-siti');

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
                'template' => ['slug', 'component_slug'],
            ]);

        $response->assertJsonMissingPath('user_id')
            ->assertJsonMissingPath('view_count')
            ->assertJsonMissingPath('id');
    }

    public function test_show_unpublished_invitation_returns_404(): void
    {
        $this->createInvitation(['is_published' => false]);

        $this->getJson('/api/invitations/budi-siti')->assertStatus(404);
    }

    public function test_show_nonexistent_invitation_returns_404(): void
    {
        $this->getJson('/api/invitations/does-not-exist')->assertStatus(404);
    }

    public function test_show_increments_view_count(): void
    {
        $this->createInvitation();
        $this->getJson('/api/invitations/budi-siti')->assertStatus(200);
        $this->getJson('/api/invitations/budi-siti')->assertStatus(200);

        $this->assertSame(2, Invitation::where('slug', 'budi-siti')->first()->view_count);
    }

    public function test_rsvp_success(): void
    {
        $this->createInvitation();

        $response = $this->postJson('/api/invitations/budi-siti/rsvp', [
            'name' => 'Andi',
            'attendance' => 'hadir',
            'message' => 'Selamat menempuh hidup baru!',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('rsvps', [
            'invitation_id' => Invitation::where('slug', 'budi-siti')->first()->id,
            'name' => 'Andi',
            'attendance' => 'hadir',
        ]);
    }

    public function test_rsvp_with_invalid_attendance_returns_422(): void
    {
        $this->createInvitation();

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'name' => 'Andi',
            'attendance' => 'mungkin',
        ])->assertStatus(422);
    }

    public function test_rsvp_rate_limited_after_5_requests(): void
    {
        $this->createInvitation();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/invitations/budi-siti/rsvp', [
                'name' => "Andi {$i}",
                'attendance' => 'hadir',
            ])->assertStatus(201);
        }

        $this->postJson('/api/invitations/budi-siti/rsvp', [
            'name' => 'Andi',
            'attendance' => 'hadir',
        ])->assertStatus(429);
    }

    public function test_show_guest_by_code(): void
    {
        $this->createInvitation();
        $guest = Guest::create([
            'invitation_id' => Invitation::where('slug', 'budi-siti')->first()->id,
            'name' => 'Andi',
            'slug_code' => 'andi-1234',
        ]);

        $this->getJson("/api/invitations/budi-siti/guest/{$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonPath('guest.name', 'Andi');
    }

    public function test_show_guest_not_found_returns_404(): void
    {
        $this->createInvitation();

        $this->getJson('/api/invitations/budi-siti/guest/no-such-code')->assertStatus(404);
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
}
