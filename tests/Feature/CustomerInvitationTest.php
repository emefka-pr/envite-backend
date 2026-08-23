<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_returns_404_when_no_invitation(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->getJson('/api/customer/invitation')->assertStatus(404);
    }

    public function test_store_creates_invitation(): void
    {
        $user = $this->makeUser();
        $template = $this->makeTemplate();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/customer/invitation', [
            'template_id' => $template->id,
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['invitation' => ['slug', 'groom_name', 'bride_name']]);

        $this->assertDatabaseHas('invitations', [
            'user_id' => $user->id,
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ]);
    }

    public function test_store_rejects_inactive_template(): void
    {
        $user = $this->makeUser();
        $template = $this->makeTemplate(['status' => 'inactive']);
        Sanctum::actingAs($user);

        $this->postJson('/api/customer/invitation', [
            'template_id' => $template->id,
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ])->assertStatus(422);
    }

    public function test_show_returns_own_invitation(): void
    {
        $user = $this->makeUser();
        $this->makeInvitationFor($user);
        Sanctum::actingAs($user);

        $this->getJson('/api/customer/invitation')
            ->assertStatus(200)
            ->assertJsonPath('invitation.groom_name', 'Budi');
    }

    public function test_update_own_invitation(): void
    {
        $user = $this->makeUser();
        $this->makeInvitationFor($user);
        Sanctum::actingAs($user);

        $this->putJson('/api/customer/invitation', [
            'groom_nickname' => 'Bud',
            'story' => 'Alkisah...',
        ])->assertStatus(200);

        $this->assertDatabaseHas('invitations', [
            'user_id' => $user->id,
            'groom_nickname' => 'Bud',
            'story' => 'Alkisah...',
        ]);
    }

    public function test_customer_a_cannot_see_or_edit_customer_b_invitation(): void
    {
        $userA = $this->makeUser('a@example.com');
        $userB = $this->makeUser('b@example.com');
        $this->makeInvitationFor($userB);
        Sanctum::actingAs($userA);

        $this->getJson('/api/customer/invitation')->assertStatus(404);

        $this->putJson('/api/customer/invitation', [
            'groom_nickname' => 'Hacked',
        ])->assertStatus(404);

        $this->assertDatabaseMissing('invitations', [
            'groom_nickname' => 'Hacked',
        ]);
    }

    public function test_endpoints_reject_unauthenticated_requests(): void
    {
        $this->getJson('/api/customer/invitation')->assertStatus(401);
        $this->postJson('/api/customer/invitation')->assertStatus(401);
        $this->putJson('/api/customer/invitation')->assertStatus(401);
    }

    public function test_upload_cover(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();
        $this->makeInvitationFor($user);
        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->image('cover.jpg', 100, 100);

        $response = $this->postJson('/api/customer/invitation/cover', [
            'cover' => $file,
        ]);

        $response->assertStatus(200);

        $path = $response->json('cover_image');
        $this->assertStringStartsWith('invitations/covers/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_gallery_appends(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();
        $invitation = $this->makeInvitationFor($user);
        $invitation->gallery = ['invitations/gallery/old.jpg'];
        $invitation->save();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/customer/invitation/gallery', [
            'gallery' => [
                UploadedFile::fake()->image('a.jpg', 100, 100),
                UploadedFile::fake()->image('b.jpg', 100, 100),
            ],
        ]);

        $response->assertStatus(200);

        $updated = Invitation::find($invitation->id);
        $this->assertContains('invitations/gallery/old.jpg', $updated->gallery);
        $this->assertCount(3, $updated->gallery);

        foreach (array_slice($updated->gallery, 1) as $path) {
            $this->assertStringStartsWith('invitations/gallery/', $path);
            Storage::disk('public')->assertExists($path);
        }
    }

    protected function makeUser(string $email = 'customer@example.com'): User
    {
        return User::create([
            'name' => 'Customer',
            'email' => $email,
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);
    }

    protected function makeTemplate(array $overrides = []): Template
    {
        return Template::create(array_merge([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
        ], $overrides));
    }

    protected function makeInvitationFor(User $user): Invitation
    {
        return Invitation::create([
            'user_id' => $user->id,
            'template_id' => $this->makeTemplate()->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ]);
    }
}
