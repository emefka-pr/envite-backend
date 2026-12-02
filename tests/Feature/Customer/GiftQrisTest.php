<?php

namespace Tests\Feature\Customer;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesTemplateTiers;
use Tests\TestCase;

class GiftQrisTest extends TestCase
{
    use CreatesTemplateTiers;
    use RefreshDatabase;

    public function test_customer_can_upload_qris(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate());

        $this->actingAs($customer)
            ->post('/invitation/gift-qris', ['qris' => UploadedFile::fake()->image('qris.png')])
            ->assertRedirect();

        $this->assertNotNull($invitation->refresh()->gift_qris_image);
        Storage::disk('public')->assertExists($invitation->gift_qris_image);
    }

    public function test_replacing_qris_deletes_the_old_file(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate());

        $this->actingAs($customer)
            ->post('/invitation/gift-qris', ['qris' => UploadedFile::fake()->image('first.png')])
            ->assertRedirect();
        $first = $invitation->refresh()->gift_qris_image;

        $this->actingAs($customer)
            ->post('/invitation/gift-qris', ['qris' => UploadedFile::fake()->image('second.png')])
            ->assertRedirect();
        $second = $invitation->refresh()->gift_qris_image;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_customer_can_delete_qris(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), [
            'gift_qris_image' => 'invitations/qris/old.webp',
        ]);
        Storage::disk('public')->put('invitations/qris/old.webp', 'x');

        $this->actingAs($customer)->delete('/invitation/gift-qris')->assertRedirect();

        $this->assertNull($invitation->refresh()->gift_qris_image);
        Storage::disk('public')->assertMissing('invitations/qris/old.webp');
    }

    public function test_qris_validation_rejects_non_image_and_large_files(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $this->makeInvitation($customer, $this->makeTemplate());

        $this->actingAs($customer)
            ->post('/invitation/gift-qris', ['qris' => UploadedFile::fake()->create('qris.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('qris');

        $this->actingAs($customer)
            ->post('/invitation/gift-qris', ['qris' => UploadedFile::fake()->image('big.png')->size(6000)])
            ->assertSessionHasErrors('qris');
    }

    public function test_public_api_exposes_absolute_qris_url(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), [
            'is_published' => true,
            'gift_qris_image' => 'invitations/qris/qris.webp',
        ]);
        $guest = $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'slug_code' => 'tokentest1234',
        ]);

        $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")
            ->assertOk()
            ->assertJsonPath('gift_qris_image', 'http://localhost:8000/storage/invitations/qris/qris.webp');
    }

    public function test_public_api_returns_null_qris_when_not_set(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitation($customer, $this->makeTemplate(), [
            'is_published' => true,
            'gift_qris_image' => null,
        ]);
        $guest = $invitation->guests()->create([
            'name' => 'Ahmad Fauzi',
            'slug_code' => 'tokentest1234',
        ]);

        $this->getJson("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")
            ->assertOk()
            ->assertJsonPath('gift_qris_image', null);
    }

    protected function makeUser(string $role, string $email): User
    {
        $user = User::create([
            'name' => ucfirst($role),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
        $user->markEmailAsVerified();

        return $user;
    }

    protected function makeTemplate(): Template
    {
        return Template::create([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
            'tier_id' => $this->freeTier()->id,
        ]);
    }

    protected function makeInvitation(User $user, Template $template, array $overrides = []): Invitation
    {
        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ], $overrides));
    }
}
