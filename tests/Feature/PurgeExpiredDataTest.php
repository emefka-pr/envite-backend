<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurgeExpiredDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_reports_without_changing_anything(): void
    {
        Storage::fake('public');

        $invitation = $this->createExpiredInvitation(daysAgo: 120);
        $guest = $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);
        $invitation->rsvps()->create([
            'guest_id' => $guest->id,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'message' => 'Selamat ya',
        ]);

        $this->artisan('data:purge-expired', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame('Andi', $guest->refresh()->name);
        $this->assertSame(1, $invitation->rsvps()->count());
        $this->assertSame('Selamat ya', $invitation->rsvps()->first()->message);
    }

    public function test_it_anonymises_guests_and_rsvps_and_deletes_media(): void
    {
        Storage::fake('public');

        $invitation = $this->createExpiredInvitation(daysAgo: 120, overrides: [
            'cover_image' => 'invitations/covers/c.jpg',
            'gallery' => ['invitations/gallery/g.jpg'],
            'story' => 'Kisah kami',
            'gift_accounts' => [['type' => 'bank', 'bank_name' => 'BCA', 'account_number' => '123', 'account_holder' => 'Budi']],
        ]);

        Storage::disk('public')->put('invitations/covers/c.jpg', 'c');
        Storage::disk('public')->put('invitations/gallery/g.jpg', 'g');

        $guest = $invitation->guests()->create([
            'name' => 'Andi',
            'phone' => '628123456789',
            'slug_code' => 'andi-token',
        ]);
        $invitation->rsvps()->create([
            'guest_id' => $guest->id,
            'name' => 'Andi',
            'attendance' => 'hadir',
            'message' => 'Selamat ya',
        ]);

        $this->artisan('data:purge-expired')->assertSuccessful();

        $guest->refresh();
        $invitation->refresh();

        $this->assertSame('Tamu', $guest->name);
        $this->assertNull($guest->phone);
        $this->assertNotSame('andi-token', $guest->slug_code);

        $rsvp = $invitation->rsvps()->first();
        $this->assertSame('Tamu', $rsvp->name);
        $this->assertNull($rsvp->message);
        $this->assertNull($rsvp->guest_id);

        $this->assertNull($invitation->cover_image);
        $this->assertSame([], $invitation->gallery);
        $this->assertNull($invitation->story);
        $this->assertSame([], $invitation->gift_accounts);

        Storage::disk('public')->assertMissing('invitations/covers/c.jpg');
        Storage::disk('public')->assertMissing('invitations/gallery/g.jpg');

        // Statistics survive: the rows still exist.
        $this->assertSame(1, $invitation->rsvps()->count());
        $this->assertSame(1, $invitation->guests()->count());
    }

    public function test_recently_expired_invitations_are_untouched(): void
    {
        $invitation = $this->createExpiredInvitation(daysAgo: 10);
        $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $this->artisan('data:purge-expired')->assertSuccessful();

        $this->assertSame('Andi', $invitation->guests()->first()->name);
    }

    public function test_invitations_without_expiry_are_untouched(): void
    {
        $invitation = $this->createExpiredInvitation(daysAgo: 0, overrides: ['expired_at' => null]);
        $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $this->artisan('data:purge-expired')->assertSuccessful();

        $this->assertSame('Andi', $invitation->guests()->first()->name);
    }

    public function test_the_days_option_is_respected(): void
    {
        $invitation = $this->createExpiredInvitation(daysAgo: 40);
        $invitation->guests()->create(['name' => 'Andi', 'slug_code' => 'andi-token']);

        $this->artisan('data:purge-expired', ['--days' => 30])->assertSuccessful();

        $this->assertSame('Tamu', $invitation->guests()->first()->name);
    }

    protected function createExpiredInvitation(int $daysAgo, array $overrides = []): Invitation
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
            'expired_at' => today()->subDays($daysAgo),
        ], $overrides));
    }
}
