<?php

namespace Tests\Feature\Customer;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_admin_cannot_access_customer_dashboard(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');

        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
    }

    public function test_customer_without_invitation_sees_empty_metrics(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('dashboard/index')
                ->where('metrics.has_invitation', false));
    }

    public function test_customer_with_invitation_sees_metrics(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer, ['is_published' => true]);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('dashboard/index')
                ->where('metrics.has_invitation', true)
                ->where('metrics.invitation.groom_name', 'Budi')
                ->where('metrics.view_count', 0)
                ->where('metrics.rsvp_count', 0));
    }

    public function test_customer_can_create_invitation_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate();

        $response = $this->actingAs($customer)->post('/invitation', [
            'template_id' => $template->id,
            'groom_name' => 'Agus',
            'bride_name' => 'Dewi',
        ]);

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('invitations', [
            'user_id' => $customer->id,
            'groom_name' => 'Agus',
            'bride_name' => 'Dewi',
        ]);
    }

    public function test_customer_cannot_create_second_invitation(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate();
        $this->makeInvitationFor($customer, [], $template);

        $this->actingAs($customer)->post('/invitation', [
            'template_id' => $template->id,
            'groom_name' => 'Agus',
            'bride_name' => 'Dewi',
        ])->assertSessionHasErrors('template_id');
    }

    public function test_customer_can_edit_invitation_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)
            ->get('/invitation/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/edit')
                ->where('invitation.groom_name', 'Budi'));

        $this->actingAs($customer)->put('/invitation', [
            'groom_nickname' => 'Bud',
            'story' => 'Alkisah...',
        ])->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'user_id' => $customer->id,
            'groom_nickname' => 'Bud',
            'story' => 'Alkisah...',
        ]);
    }

    public function test_customer_can_upload_cover_via_web(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->post('/invitation/cover', [
            'cover' => UploadedFile::fake()->image('cover.jpg', 100, 100),
        ])->assertRedirect();

        $invitation = Invitation::where('user_id', $customer->id)->first();
        $this->assertStringStartsWith('invitations/covers/', $invitation->cover_image);
        Storage::disk('public')->assertExists($invitation->cover_image);
    }

    public function test_customer_can_upload_gallery_via_web(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);
        $invitation->gallery = ['invitations/gallery/old.jpg'];
        $invitation->save();

        $this->actingAs($customer)->post('/invitation/gallery', [
            'gallery' => [
                UploadedFile::fake()->image('a.jpg', 100, 100),
                UploadedFile::fake()->image('b.jpg', 100, 100),
            ],
        ])->assertRedirect();

        $updated = Invitation::find($invitation->id);
        $this->assertCount(3, $updated->gallery);
        $this->assertContains('invitations/gallery/old.jpg', $updated->gallery);
    }

    protected function makeUser(string $role, string $email = 'customer@example.com'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password',
            'role' => $role,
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
