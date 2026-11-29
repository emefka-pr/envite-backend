<?php

namespace Tests\Feature\Customer;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ImageOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cover_is_converted_to_webp_and_stripped_of_exif(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $this->makeInvitation($customer);

        // 2000x1200 JPEG: wider than the 1600px cover target.
        $file = UploadedFile::fake()->image('cover.jpg', 2000, 1200);

        $this->actingAs($customer)
            ->post('/invitation/cover', ['cover' => $file])
            ->assertRedirect();

        $path = Invitation::first()->cover_image;

        $this->assertNotNull($path);
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);

        $contents = Storage::disk('public')->get($path);

        // WebP magic bytes: "RIFF....WEBP".
        $this->assertSame('RIFF', substr($contents, 0, 4));
        $this->assertSame('WEBP', substr($contents, 8, 4));

        // No JPEG APP1/EXIF marker survives re-encoding.
        $this->assertStringNotContainsString('Exif', $contents);

        [$width, $height] = getimagesizefromstring($contents);

        $this->assertSame(1600, $width);
        $this->assertSame(960, $height);
    }

    public function test_small_images_are_not_upscaled(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $this->makeInvitation($customer);

        $this->actingAs($customer)
            ->post('/invitation/cover', ['cover' => UploadedFile::fake()->image('small.jpg', 800, 600)])
            ->assertRedirect();

        $contents = Storage::disk('public')->get(Invitation::first()->cover_image);
        [$width, $height] = getimagesizefromstring($contents);

        $this->assertSame(800, $width);
        $this->assertSame(600, $height);
    }

    public function test_narrow_images_are_rejected(): void
    {
        $customer = $this->makeUser();
        $this->makeInvitation($customer);

        $this->actingAs($customer)
            ->post('/invitation/cover', ['cover' => UploadedFile::fake()->image('tiny.jpg', 200, 200)])
            ->assertSessionHasErrors('image');
    }

    public function test_gallery_is_capped_at_twelve_photos(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);

        $existing = array_map(fn ($i) => "invitations/gallery/old-{$i}.webp", range(1, 11));
        $invitation->update(['gallery' => $existing]);

        // Two more would make 13: rejected.
        $this->actingAs($customer)->post('/invitation/gallery', [
            'gallery' => [
                UploadedFile::fake()->image('a.jpg', 1000, 800),
                UploadedFile::fake()->image('b.jpg', 1000, 800),
            ],
        ])->assertSessionHasErrors('gallery');

        // One more fits exactly.
        $this->actingAs($customer)->post('/invitation/gallery', [
            'gallery' => [UploadedFile::fake()->image('c.jpg', 1000, 800)],
        ])->assertSessionHasNoErrors();

        $this->assertCount(12, $invitation->refresh()->gallery);
    }

    public function test_service_rejects_when_gallery_is_full(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $invitation = $this->makeInvitation($customer);
        $invitation->update([
            'gallery' => array_map(fn ($i) => "gallery-{$i}.webp", range(1, InvitationService::MAX_GALLERY)),
        ]);

        $this->expectException(ValidationException::class);

        app(InvitationService::class)->uploadGallery($customer, [
            UploadedFile::fake()->image('x.jpg', 1000, 800),
        ]);
    }

    public function test_reprocess_command_converts_legacy_jpegs(): void
    {
        Storage::fake('public');

        // A legacy JPEG stored before the pipeline existed.
        $image = imagecreatetruecolor(2000, 1000);
        ob_start();
        imagejpeg($image);
        $raw = ob_get_clean();
        imagedestroy($image);

        Storage::disk('public')->put('invitations/covers/legacy.jpg', $raw);

        $this->artisan('images:reprocess', ['--dry-run' => true])
            ->assertSuccessful();

        Storage::disk('public')->assertExists('invitations/covers/legacy.jpg');

        $this->artisan('images:reprocess')->assertSuccessful();

        Storage::disk('public')->assertMissing('invitations/covers/legacy.jpg');
        Storage::disk('public')->assertExists('invitations/covers/legacy.webp');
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
