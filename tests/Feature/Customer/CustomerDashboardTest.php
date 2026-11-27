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

class CustomerDashboardTest extends TestCase
{
    use CreatesTemplateTiers;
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
            'cover' => UploadedFile::fake()->image('cover.jpg', 1200, 800),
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
                UploadedFile::fake()->image('a.jpg', 1000, 800),
                UploadedFile::fake()->image('b.jpg', 1000, 800),
            ],
        ])->assertRedirect();

        $updated = Invitation::find($invitation->id);
        $this->assertCount(3, $updated->gallery);
        $this->assertContains('invitations/gallery/old.jpg', $updated->gallery);
    }

    public function test_customer_can_upload_groom_and_bride_photos_via_web(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->post('/invitation/groom-photo', [
            'groom_photo' => UploadedFile::fake()->image('groom.jpg', 1000, 1200),
        ])->assertRedirect();

        $this->actingAs($customer)->post('/invitation/bride-photo', [
            'bride_photo' => UploadedFile::fake()->image('bride.jpg', 1000, 1200),
        ])->assertRedirect();

        $invitation = Invitation::where('user_id', $customer->id)->first();
        $this->assertStringStartsWith('invitations/couple/', $invitation->groom_photo);
        $this->assertStringStartsWith('invitations/couple/', $invitation->bride_photo);
        Storage::disk('public')->assertExists($invitation->groom_photo);
        Storage::disk('public')->assertExists($invitation->bride_photo);
    }

    public function test_uploading_a_new_groom_photo_deletes_the_previous_file(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer, [
            'groom_photo' => 'invitations/couple/old.jpg',
        ]);

        Storage::disk('public')->put('invitations/couple/old.jpg', 'old');

        $this->actingAs($customer)->post('/invitation/groom-photo', [
            'groom_photo' => UploadedFile::fake()->image('new.jpg', 1000, 1200),
        ])->assertRedirect();

        $invitation = Invitation::where('user_id', $customer->id)->first();
        $this->assertNotSame('invitations/couple/old.jpg', $invitation->groom_photo);
        Storage::disk('public')->assertMissing('invitations/couple/old.jpg');
        Storage::disk('public')->assertExists($invitation->groom_photo);
    }

    public function test_customer_can_delete_own_groom_and_bride_photos(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer, [
            'groom_photo' => 'invitations/couple/groom.jpg',
            'bride_photo' => 'invitations/couple/bride.jpg',
        ]);

        Storage::disk('public')->put('invitations/couple/groom.jpg', 'groom');
        Storage::disk('public')->put('invitations/couple/bride.jpg', 'bride');

        $this->actingAs($customer)->delete('/invitation/groom-photo')->assertRedirect();
        $this->actingAs($customer)->delete('/invitation/bride-photo')->assertRedirect();

        $invitation = Invitation::where('user_id', $customer->id)->first();
        $this->assertNull($invitation->groom_photo);
        $this->assertNull($invitation->bride_photo);
        Storage::disk('public')->assertMissing('invitations/couple/groom.jpg');
        Storage::disk('public')->assertMissing('invitations/couple/bride.jpg');
    }

    public function test_groom_photo_upload_rejects_non_image(): void
    {
        Storage::fake('public');
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->post('/invitation/groom-photo', [
            'groom_photo' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('groom_photo');
    }

    public function test_customer_can_save_youtube_music_url_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->put('/invitation', [
            'music_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'user_id' => $customer->id,
            'music_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
    }

    public function test_customer_cannot_save_unsupported_music_url_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->put('/invitation', [
            'music_url' => 'https://open.spotify.com/track/4YwIOEhqg57IX2QasbetBi',
        ])->assertSessionHasErrors('music_url');
    }

    public function test_create_page_exposes_active_templates_with_thumbnail_and_price(): void
    {
        $customer = $this->makeUser('customer');
        $tier = $this->paidTier(1, 150000, 'signature');
        $this->makeTemplate([
            'name' => 'Premium One',
            'slug' => 'premium-one',
            'component_slug' => 'premium-one',
            'thumbnail' => 'template-thumbnails/premium-one.jpg',
            'preview_url' => 'https://example.com/preview/premium-one',
            'category' => 'javanese',
            'tier_id' => $tier->id,
        ]);
        $this->makeTemplate([
            'name' => 'Hidden One',
            'slug' => 'hidden-one',
            'component_slug' => 'hidden-one',
            'status' => 'inactive',
        ]);

        $this->actingAs($customer)
            ->get('/invitation/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/create')
                ->has('templates', 1)
                ->where('templates.0.name', 'Premium One')
                ->where('templates.0.thumbnail', 'template-thumbnails/premium-one.jpg')
                ->where('templates.0.preview_url', 'https://example.com/preview/premium-one')
                ->where('templates.0.category', 'javanese')
                ->where('templates.0.tier.name', 'Signature')
                ->where('templates.0.tier.level', 1)
                ->where('templates.0.tier.price', '150000.00'));
    }

    public function test_templates_in_an_inactive_tier_are_hidden_from_customers(): void
    {
        $customer = $this->makeUser('customer');
        $inactive = $this->makeTier([
            'slug' => 'retired',
            'name' => 'Retired',
            'level' => 9,
            'price' => 100000,
            'is_active' => false,
        ]);

        $this->makeTemplate([
            'name' => 'Retired One',
            'slug' => 'retired-one',
            'component_slug' => 'retired-one',
            'tier_id' => $inactive->id,
        ]);

        $this->actingAs($customer)
            ->get('/invitation/create')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('templates', 0));
    }

    public function test_edit_page_exposes_current_template_and_active_templates(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate(['thumbnail' => 'template-thumbnails/classic.jpg']);
        $this->makeInvitationFor($customer, [], $template);

        $this->actingAs($customer)
            ->get('/invitation/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/edit')
                ->where('invitation.template.id', $template->id)
                ->where('invitation.template.name', 'Classic Elegant')
                ->where('invitation.template.thumbnail', 'template-thumbnails/classic.jpg')
                ->has('templates', 1));
    }

    public function test_customer_can_publish_and_unpublish_own_invitation(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer, ['is_published' => false]);

        $this->actingAs($customer)->put('/invitation/publish', ['is_published' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('invitations', ['id' => $invitation->id, 'is_published' => true]);

        $this->actingAs($customer)->put('/invitation/publish', ['is_published' => false])
            ->assertRedirect();

        $this->assertDatabaseHas('invitations', ['id' => $invitation->id, 'is_published' => false]);
    }

    public function test_publish_requires_boolean_flag(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->put('/invitation/publish', [])
            ->assertSessionHasErrors('is_published');
    }

    public function test_publish_without_invitation_returns_validation_error(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->put('/invitation/publish', ['is_published' => true])
            ->assertSessionHasErrors('invitation');
    }

    public function test_admin_cannot_use_customer_publish_route(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');

        $this->actingAs($admin)->put('/invitation/publish', ['is_published' => true])
            ->assertForbidden();
    }

    public function test_edit_page_exposes_publication_state(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer, [
            'is_published' => true,
            'expired_at' => '2026-12-31',
        ]);

        $this->actingAs($customer)
            ->get('/invitation/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/edit')
                ->where('invitation.is_published', true)
                ->where('invitation.expired_at', '2026-12-31'));
    }

    public function test_dashboard_exposes_guest_preview_link(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);
        $guest = $invitation->guests()->create([
            'name' => 'Andi',
            'slug_code' => 'andi-token',
        ]);

        config(['app.frontend_url' => 'http://localhost:4321']);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('metrics.invitation.preview_url', "http://localhost:4321/{$invitation->slug}?to={$guest->slug_code}")
                ->where('metrics.invitation.has_guest', true)
                ->where('metrics.invitation.guest_count', 1));
    }

    public function test_dashboard_has_no_preview_link_without_guests(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('metrics.invitation.preview_url', null)
                ->where('metrics.invitation.has_guest', false));
    }

    public function test_dashboard_metrics_count_attending_guests(): void
    {
        $customer = $this->makeUser('customer');
        $invitation = $this->makeInvitationFor($customer);

        $invitation->rsvps()->create(['name' => 'A', 'attendance' => 'hadir', 'guests' => 3]);
        $invitation->rsvps()->create(['name' => 'B', 'attendance' => 'hadir', 'guests' => 2]);
        $invitation->rsvps()->create(['name' => 'C', 'attendance' => 'hadir', 'guests' => null]);
        $invitation->rsvps()->create(['name' => 'D', 'attendance' => 'tidak_hadir']);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('metrics.attending_count', 3)
                ->where('metrics.attending_guests', 6)
                ->where('metrics.declined_count', 1));
    }

    public function test_edit_page_exposes_gift_accounts(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer, [
            'gift_accounts' => [
                [
                    'type' => 'bank',
                    'bank_name' => 'BCA',
                    'account_number' => '1234567890',
                    'account_holder' => 'Budi',
                ],
            ],
            'gift_address' => 'Jl. Merdeka No. 10',
        ]);

        $this->actingAs($customer)
            ->get('/invitation/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/edit')
                ->where('invitation.gift_accounts.0.bank_name', 'BCA')
                ->where('invitation.gift_address', 'Jl. Merdeka No. 10'));
    }

    public function test_customer_can_save_gift_accounts_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->put('/invitation', [
            'gift_accounts' => [
                [
                    'type' => 'ewallet',
                    'label' => 'Mempelai Wanita',
                    'bank_name' => 'DANA',
                    'account_number' => '081234567890',
                    'account_holder' => 'Siti',
                ],
            ],
            'gift_address' => 'Jl. Merdeka No. 10',
        ])->assertRedirect();

        $invitation = Invitation::where('user_id', $customer->id)->first();

        $this->assertCount(1, $invitation->gift_accounts);
        $this->assertSame('ewallet', $invitation->gift_accounts[0]['type']);
        $this->assertSame('Jl. Merdeka No. 10', $invitation->gift_address);
    }

    public function test_customer_gets_nested_gift_account_errors_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->put('/invitation', [
            'gift_accounts' => [
                [
                    'type' => 'bank',
                    'bank_name' => '',
                    'account_number' => '1234567890',
                    'account_holder' => 'Budi',
                ],
            ],
        ])->assertSessionHasErrors('gift_accounts.0.bank_name');
    }

    public function test_customer_can_change_template_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $current = $this->makeTemplate();
        $next = $this->makeTemplate([
            'name' => 'Javanese Elegant',
            'slug' => 'javanese-elegant',
            'component_slug' => 'javanese-elegant',
        ]);
        $this->makeInvitationFor($customer, [], $current);

        $this->actingAs($customer)->put('/invitation', [
            'template_id' => $next->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'user_id' => $customer->id,
            'template_id' => $next->id,
        ]);
    }

    public function test_customer_cannot_change_to_inactive_template_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $current = $this->makeTemplate();
        $inactive = $this->makeTemplate([
            'name' => 'Retired',
            'slug' => 'retired',
            'component_slug' => 'retired',
            'status' => 'inactive',
        ]);
        $this->makeInvitationFor($customer, [], $current);

        $this->actingAs($customer)->put('/invitation', [
            'template_id' => $inactive->id,
        ])->assertSessionHasErrors('template_id');

        $this->assertDatabaseHas('invitations', [
            'user_id' => $customer->id,
            'template_id' => $current->id,
        ]);
    }

    public function test_edit_page_returns_dates_in_datetime_local_format(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer, [
            'akad_date' => '2026-11-11 10:00:00',
            'resepsi_date' => '2026-11-12 19:30:00',
        ]);

        $this->actingAs($customer)
            ->get('/invitation/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('invitation/edit')
                ->where('invitation.akad_date', '2026-11-11T10:00')
                ->where('invitation.resepsi_date', '2026-11-12T19:30'));
    }

    public function test_customer_can_save_event_dates_without_timezone_shift(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->put('/invitation', [
            'akad_date' => '2026-11-11T10:00',
            'resepsi_date' => '2026-11-12T19:30',
        ])->assertRedirect();

        $invitation = Invitation::where('user_id', $customer->id)->first();

        $this->assertSame('2026-11-11 10:00:00', $invitation->akad_date->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-12 19:30:00', $invitation->resepsi_date->format('Y-m-d H:i:s'));
    }

    public function test_customer_cannot_save_invalid_event_date_via_web(): void
    {
        $customer = $this->makeUser('customer');
        $this->makeInvitationFor($customer);

        $this->actingAs($customer)->put('/invitation', [
            'akad_date' => 'not-a-date',
        ])->assertSessionHasErrors('akad_date');
    }

    protected function makeUser(string $role, string $email = 'customer@example.com'): User
    {
        $u = User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
        $u->markEmailAsVerified();

        return $u;
    }

    protected function makeTemplate(array $overrides = []): Template
    {
        return Template::create(array_merge([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
            'tier_id' => $this->freeTier()->id,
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
