<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * `images:reprocess` renames every legacy upload to `.webp`, so every column
 * that stores one of those paths has to follow. Otherwise the row keeps
 * pointing at a file the command just deleted.
 */
class ReprocessImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cover_path_in_the_database_follows_the_conversion(): void
    {
        Storage::fake('public');

        $invitation = $this->makeInvitation();
        $invitation->update(['cover_image' => 'invitations/covers/legacy.jpg']);
        Storage::disk('public')->put('invitations/covers/legacy.jpg', $this->jpeg(2000, 1000));

        $this->artisan('images:reprocess')->assertSuccessful();

        Storage::disk('public')->assertMissing('invitations/covers/legacy.jpg');
        Storage::disk('public')->assertExists('invitations/covers/legacy.webp');

        $this->assertSame('invitations/covers/legacy.webp', $invitation->refresh()->cover_image);
    }

    public function test_gallery_paths_in_the_database_follow_the_conversion(): void
    {
        Storage::fake('public');

        $invitation = $this->makeInvitation();
        $invitation->update(['gallery' => [
            'invitations/gallery/one.jpg',
            'invitations/gallery/two.png',
        ]]);
        Storage::disk('public')->put('invitations/gallery/one.jpg', $this->jpeg(800, 600));
        Storage::disk('public')->put('invitations/gallery/two.png', $this->jpeg(800, 600));

        $this->artisan('images:reprocess')->assertSuccessful();

        $this->assertSame([
            'invitations/gallery/one.webp',
            'invitations/gallery/two.webp',
        ], $invitation->refresh()->gallery);
    }

    public function test_template_thumbnail_path_follows_the_conversion(): void
    {
        Storage::fake('public');

        $template = Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
            'thumbnail' => 'template-thumbnails/legacy.jpg',
        ]);
        Storage::disk('public')->put('template-thumbnails/legacy.jpg', $this->jpeg(1200, 900));

        $this->artisan('images:reprocess')->assertSuccessful();

        $this->assertSame('template-thumbnails/legacy.webp', $template->refresh()->thumbnail);
    }

    public function test_conversion_does_not_overwrite_another_rows_existing_webp(): void
    {
        Storage::fake('public');

        // Invitation A still points at the legacy JPEG, invitation B already
        // owns the `.webp` with the same base name.
        $a = $this->makeInvitation('a-couple', 'a@example.com');
        $a->update(['cover_image' => 'invitations/covers/same.jpg']);

        $b = $this->makeInvitation('b-couple', 'b@example.com');
        $b->update(['cover_image' => 'invitations/covers/same.webp']);

        Storage::disk('public')->put('invitations/covers/same.jpg', $this->jpeg(1000, 800));
        Storage::disk('public')->put('invitations/covers/same.webp', 'B-ORIGINAL-BYTES');

        $this->artisan('images:reprocess')->assertSuccessful();

        // B's file must survive untouched, and A must point at its own object.
        $this->assertSame('B-ORIGINAL-BYTES', Storage::disk('public')->get('invitations/covers/same.webp'));

        $updated = $a->refresh()->cover_image;

        $this->assertNotSame('invitations/covers/same.jpg', $updated);
        $this->assertNotSame('invitations/covers/same.webp', $updated);
        Storage::disk('public')->assertExists($updated);
    }

    public function test_dry_run_changes_neither_storage_nor_the_database(): void
    {
        Storage::fake('public');

        $invitation = $this->makeInvitation();
        $invitation->update(['cover_image' => 'invitations/covers/legacy.jpg']);
        Storage::disk('public')->put('invitations/covers/legacy.jpg', $this->jpeg(1200, 900));

        $this->artisan('images:reprocess', ['--dry-run' => true])->assertSuccessful();

        Storage::disk('public')->assertExists('invitations/covers/legacy.jpg');
        Storage::disk('public')->assertMissing('invitations/covers/legacy.webp');
        $this->assertSame('invitations/covers/legacy.jpg', $invitation->refresh()->cover_image);
    }

    protected function makeInvitation(string $slug = 'budi-siti', string $email = 'customer@example.com'): Invitation
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => $email,
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $template = Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-'.$slug,
            'component_slug' => 'classic-'.$slug,
            'status' => 'active',
        ]);

        return Invitation::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => $slug,
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ]);
    }

    protected function jpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagejpeg($image);
        $raw = (string) ob_get_clean();
        imagedestroy($image);

        return $raw;
    }
}
