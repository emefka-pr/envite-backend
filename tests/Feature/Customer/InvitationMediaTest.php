<?php

namespace Tests\Feature\Customer;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvitationMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploading_a_new_cover_deletes_the_previous_file(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $invitation = $this->makeInvitationFor($customer, [
            'cover_image' => 'invitations/covers/old.jpg',
        ]);

        Storage::disk('public')->put('invitations/covers/old.jpg', 'old');

        $this->actingAs($customer)
            ->post('/invitation/cover', ['cover' => UploadedFile::fake()->image('new.jpg')])
            ->assertRedirect();

        $invitation->refresh();

        $this->assertNotSame('invitations/covers/old.jpg', $invitation->cover_image);
        Storage::disk('public')->assertMissing('invitations/covers/old.jpg');
        Storage::disk('public')->assertExists($invitation->cover_image);
    }

    public function test_customer_can_delete_own_cover(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $invitation = $this->makeInvitationFor($customer, [
            'cover_image' => 'invitations/covers/cover.jpg',
        ]);

        Storage::disk('public')->put('invitations/covers/cover.jpg', 'cover');

        $this->actingAs($customer)
            ->delete('/invitation/cover')
            ->assertRedirect();

        $this->assertNull($invitation->refresh()->cover_image);
        Storage::disk('public')->assertMissing('invitations/covers/cover.jpg');
    }

    public function test_customer_can_delete_one_gallery_photo(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $invitation = $this->makeInvitationFor($customer, [
            'gallery' => ['invitations/gallery/one.jpg', 'invitations/gallery/two.jpg'],
        ]);

        Storage::disk('public')->put('invitations/gallery/one.jpg', 'one');
        Storage::disk('public')->put('invitations/gallery/two.jpg', 'two');

        $this->actingAs($customer)
            ->delete('/invitation/gallery/invitations/gallery/one.jpg')
            ->assertRedirect();

        $this->assertSame(['invitations/gallery/two.jpg'], $invitation->refresh()->gallery);
        Storage::disk('public')->assertMissing('invitations/gallery/one.jpg');
        Storage::disk('public')->assertExists('invitations/gallery/two.jpg');
    }

    public function test_customer_cannot_delete_a_photo_from_another_invitation(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $template = $this->makeTemplate();
        $this->makeInvitationFor($customer, [], $template);

        $other = $this->makeUser('other@example.com');
        $otherInvitation = $this->makeInvitationFor($other, [
            'slug' => 'other-invite',
            'gallery' => ['invitations/gallery/secret.jpg'],
        ], $template);

        Storage::disk('public')->put('invitations/gallery/secret.jpg', 'secret');

        $this->actingAs($customer)
            ->delete('/invitation/gallery/invitations/gallery/secret.jpg')
            ->assertSessionHasErrors('gallery');

        Storage::disk('public')->assertExists('invitations/gallery/secret.jpg');
        $this->assertSame(['invitations/gallery/secret.jpg'], $otherInvitation->refresh()->gallery);
    }

    public function test_api_customer_can_delete_cover_and_gallery_photo(): void
    {
        Storage::fake('public');

        $customer = $this->makeUser();
        $this->makeInvitationFor($customer, [
            'cover_image' => 'invitations/covers/cover.jpg',
            'gallery' => ['invitations/gallery/one.jpg'],
        ]);

        Storage::disk('public')->put('invitations/covers/cover.jpg', 'cover');
        Storage::disk('public')->put('invitations/gallery/one.jpg', 'one');

        $token = $customer->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson('/api/customer/invitation/cover')
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson('/api/customer/invitation/gallery/invitations/gallery/one.jpg')
            ->assertOk();

        $this->assertNull($customer->invitations()->first()->cover_image);
        $this->assertSame([], $customer->invitations()->first()->gallery);
    }

    protected function makeUser(string $email = 'customer@example.com'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);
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
