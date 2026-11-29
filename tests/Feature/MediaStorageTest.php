<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Services\CloudflareCache;
use App\Support\MediaDisk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uploaded media is stored on a configurable disk (`MEDIA_DISK`), so the same
 * code runs against local storage and against an S3-compatible bucket.
 *
 * These tests never touch a real bucket: a second faked disk stands in for R2,
 * which is enough to prove that writes, deletes and URL generation all follow
 * the configured disk.
 */
class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_defaults_to_the_public_disk(): void
    {
        $this->assertSame('public', MediaDisk::name());

        $base = rtrim((string) config('filesystems.disks.public.url'), '/');

        $this->assertSame($base.'/invitations/covers/abc.webp', MediaDisk::url('invitations/covers/abc.webp'));
    }

    public function test_media_url_ignores_missing_values_and_passes_absolute_urls_through(): void
    {
        $this->assertNull(MediaDisk::url(null));
        $this->assertNull(MediaDisk::url(''));
        $this->assertSame('https://cdn.example.com/a.webp', MediaDisk::url('https://cdn.example.com/a.webp'));
        $this->assertSame([], MediaDisk::urls(null));
        $this->assertSame([], MediaDisk::urls([]));
    }

    public function test_upload_writes_to_the_configured_disk_and_urls_point_at_it(): void
    {
        Storage::fake('public');
        Storage::fake('bucket', ['url' => 'https://cdn.test/media']);
        config(['filesystems.media_disk' => 'bucket']);

        $customer = $this->makeUser();
        $this->makeInvitation($customer);

        $this->actingAs($customer)
            ->post('/invitation/cover', ['cover' => UploadedFile::fake()->image('cover.jpg', 1200, 800)])
            ->assertRedirect();

        $path = $customer->invitations()->first()->cover_image;

        $this->assertNotNull($path);
        Storage::disk('bucket')->assertExists($path);
        Storage::disk('public')->assertMissing($path);

        $this->assertSame("https://cdn.test/media/{$path}", MediaDisk::url($path));
    }

    public function test_public_api_returns_absolute_media_urls(): void
    {
        Storage::fake('public', ['url' => 'http://localhost/storage']);

        $invitation = $this->makeInvitation($this->makeUser());
        $invitation->update([
            'is_published' => true,
            'cover_image' => 'invitations/covers/c.webp',
            'gallery' => ['invitations/gallery/one.webp', 'invitations/gallery/two.webp'],
        ]);

        $guest = Guest::create([
            'invitation_id' => $invitation->id,
            'name' => 'Andi',
            'slug_code' => 'andi-1234',
        ]);

        $this->getJson("/api/invitations/budi-siti?to={$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonPath('cover_image', 'http://localhost/storage/invitations/covers/c.webp')
            ->assertJsonPath('gallery', [
                'http://localhost/storage/invitations/gallery/one.webp',
                'http://localhost/storage/invitations/gallery/two.webp',
            ]);
    }

    public function test_media_sync_copies_missing_objects_and_skips_existing_ones(): void
    {
        Storage::fake('public');
        Storage::fake('bucket');

        Storage::disk('public')->put('invitations/covers/a.webp', 'A');
        Storage::disk('public')->put('invitations/gallery/b.webp', 'B');
        Storage::disk('public')->put('notes/hidden.txt', 'X');
        Storage::disk('bucket')->put('invitations/gallery/b.webp', 'EXISTING');

        $this->artisan('media:sync', ['--from' => 'public', '--to' => 'bucket'])
            ->assertSuccessful();

        $this->assertSame('A', Storage::disk('bucket')->get('invitations/covers/a.webp'));

        // Never overwrite: the destination already had this key.
        $this->assertSame('EXISTING', Storage::disk('bucket')->get('invitations/gallery/b.webp'));

        // Only media directories are copied.
        Storage::disk('bucket')->assertMissing('notes/hidden.txt');
    }

    public function test_media_sync_refuses_to_copy_a_disk_onto_itself(): void
    {
        Storage::fake('public');

        $this->artisan('media:sync', ['--from' => 'public', '--to' => 'public'])
            ->assertExitCode(1);
    }

    public function test_media_sync_dry_run_writes_nothing(): void
    {
        Storage::fake('public');
        Storage::fake('bucket');

        Storage::disk('public')->put('invitations/covers/a.webp', 'A');

        $this->artisan('media:sync', ['--from' => 'public', '--to' => 'bucket', '--dry-run' => true])
            ->assertSuccessful();

        Storage::disk('bucket')->assertMissing('invitations/covers/a.webp');
    }

    public function test_no_purge_request_is_made_when_cloudflare_is_not_configured(): void
    {
        Storage::fake('public', ['url' => 'https://cdn.test/media']);
        Http::fake();

        [$customer, $invitation] = $this->customerWithCover();

        $this->actingAs($customer)->delete('/invitation/cover')->assertRedirect();

        $this->assertNull($invitation->refresh()->cover_image);
        Http::assertNothingSent();
    }

    public function test_deleting_a_cover_purges_its_url_from_the_edge_cache(): void
    {
        Storage::fake('public', ['url' => 'https://cdn.test/media']);
        $this->enablePurge();
        Http::fake();

        [$customer, $invitation] = $this->customerWithCover();

        $this->actingAs($customer)->delete('/invitation/cover')->assertRedirect();

        $this->assertNull($invitation->refresh()->cover_image);
        Storage::disk('public')->assertMissing('invitations/covers/cover.webp');

        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'https://api.cloudflare.com/client/v4/zones/zone-123/purge_cache'
            && $request['files'] === ['https://cdn.test/media/invitations/covers/cover.webp']);
    }

    public function test_deleting_a_gallery_photo_purges_only_that_url(): void
    {
        Storage::fake('public', ['url' => 'https://cdn.test/media']);
        $this->enablePurge();
        Http::fake();

        [$customer, $invitation] = $this->customerWithCover();
        $invitation->update(['gallery' => ['invitations/gallery/one.webp', 'invitations/gallery/two.webp']]);
        Storage::disk('public')->put('invitations/gallery/one.webp', 'x');
        Storage::disk('public')->put('invitations/gallery/two.webp', 'x');

        $this->actingAs($customer)
            ->delete('/invitation/gallery/invitations/gallery/one.webp')
            ->assertRedirect();

        Http::assertSent(fn (ClientRequest $request) => $request['files'] === ['https://cdn.test/media/invitations/gallery/one.webp']);
        Http::assertSentCount(1);
    }

    public function test_a_rejected_purge_does_not_undo_the_delete(): void
    {
        Storage::fake('public', ['url' => 'https://cdn.test/media']);
        $this->enablePurge();
        Http::fake([
            'api.cloudflare.com/*' => Http::response([
                'success' => false,
                'errors' => [['code' => 9109, 'message' => 'Unauthorized']],
            ], 403),
        ]);

        [$customer, $invitation] = $this->customerWithCover();

        $this->actingAs($customer)->delete('/invitation/cover')->assertRedirect();

        // The photo is gone from the bucket and the database regardless of the
        // purge outcome; only the edge copy may linger.
        $this->assertNull($invitation->refresh()->cover_image);
        Storage::disk('public')->assertMissing('invitations/covers/cover.webp');
    }

    public function test_purge_splits_more_than_thirty_urls_into_separate_requests(): void
    {
        $this->enablePurge();
        Http::fake([
            'api.cloudflare.com/*' => Http::response(['success' => true, 'errors' => [], 'result' => []], 200),
        ]);

        $urls = array_map(fn (int $i) => "https://cdn.test/media/p/{$i}.webp", range(1, 31));

        $purged = app(CloudflareCache::class)->purge($urls);

        $this->assertSame(31, $purged);
        Http::assertSentCount(2);
    }

    public function test_purge_does_nothing_without_credentials(): void
    {
        Http::fake();

        $service = new CloudflareCache(null, null);

        $this->assertFalse($service->enabled());
        $this->assertSame(0, $service->purge(['https://cdn.test/media/a.webp']));
        Http::assertNothingSent();
    }

    /**
     * Configure a fake Cloudflare zone/token and drop the already resolved
     * singleton so the next call picks the new configuration up.
     */
    protected function enablePurge(): void
    {
        config([
            'media.purge.zone_id' => 'zone-123',
            'media.purge.token' => 'token-abc',
        ]);

        $this->app->forgetInstance(CloudflareCache::class);
    }

    /**
     * @return array{0: User, 1: Invitation}
     */
    protected function customerWithCover(): array
    {
        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);

        $invitation->update(['cover_image' => 'invitations/covers/cover.webp']);
        Storage::disk('public')->put('invitations/covers/cover.webp', 'bytes');

        return [$customer, $invitation];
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

    protected function makeInvitation(User $user): Invitation
    {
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
        ]);
    }
}
