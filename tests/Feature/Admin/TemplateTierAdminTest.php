<?php

namespace Tests\Feature\Admin;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\TemplateTier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateTierAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_manage_tiers(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($customer)->get('/admin/tiers')->assertForbidden();
        $this->actingAs($customer)->post('/admin/tiers', [])->assertForbidden();
    }

    public function test_admin_sees_the_seeded_tiers_in_level_order(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->get('/admin/tiers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/tiers')
                ->has('tiers.data', 3)
                ->where('tiers.data.0.slug', 'free')
                ->where('tiers.data.1.slug', 'signature')
                ->where('tiers.data.2.slug', 'exclusive'));
    }

    public function test_admin_can_create_a_tier(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/admin/tiers', [
            'name' => 'Platinum',
            'level' => 3,
            'price' => 400000,
            'description' => 'Paket tertinggi.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.tiers.index'));

        $this->assertDatabaseHas('template_tiers', [
            'name' => 'Platinum',
            'slug' => 'platinum',
            'level' => 3,
            'price' => 400000,
            'is_active' => true,
        ]);
    }

    public function test_tier_level_must_be_unique(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/admin/tiers', [
            'name' => 'Duplicate Level',
            'level' => 1,
            'price' => 100000,
            'is_active' => '1',
        ])->assertSessionHasErrors('level');

        $this->assertDatabaseMissing('template_tiers', ['name' => 'Duplicate Level']);
    }

    public function test_tier_slug_must_be_unique(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/admin/tiers', [
            'name' => 'Signature Copy',
            'slug' => 'signature',
            'level' => 4,
            'price' => 100000,
            'is_active' => '1',
        ])->assertSessionHasErrors('slug');
    }

    public function test_admin_can_update_a_tier_price_and_only_pending_orders_follow_it(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $tier = TemplateTier::where('slug', 'signature')->firstOrFail();
        $template = $this->makeTemplate($tier);
        $invitation = $this->makeInvitation($customer, $template);

        $pending = Order::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'template_id' => $template->id,
            'tier_name' => $tier->name,
            'tier_level' => $tier->level,
            'amount' => 150000,
            'status' => 'pending',
        ]);

        $paid = Order::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'template_id' => $template->id,
            'tier_name' => $tier->name,
            'tier_level' => $tier->level,
            'amount' => 150000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)->put("/admin/tiers/{$tier->id}", [
            'name' => 'Signature',
            'slug' => 'signature',
            'level' => 1,
            'price' => 200000,
            'description' => 'Harga baru.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.tiers.index'));

        $this->assertSame('200000.00', $pending->refresh()->amount);
        $this->assertSame('150000.00', $paid->refresh()->amount);
    }

    public function test_a_tier_that_still_has_templates_cannot_be_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $tier = TemplateTier::where('slug', 'signature')->firstOrFail();
        $this->makeTemplate($tier);

        $this->actingAs($admin)
            ->delete("/admin/tiers/{$tier->id}")
            ->assertSessionHasErrors('tier');

        $this->assertDatabaseHas('template_tiers', ['id' => $tier->id]);
    }

    public function test_an_empty_tier_can_be_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $tier = TemplateTier::create([
            'name' => 'Retired',
            'slug' => 'retired',
            'level' => 7,
            'price' => 0,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/tiers/{$tier->id}")
            ->assertRedirect(route('admin.tiers.index'));

        $this->assertDatabaseMissing('template_tiers', ['id' => $tier->id]);
    }

    public function test_templates_can_be_assigned_to_tiers_from_the_admin_form(): void
    {
        $admin = $this->makeUser('admin');
        $tier = TemplateTier::where('slug', 'exclusive')->firstOrFail();

        $this->actingAs($admin)->post('/admin/templates', [
            'name' => 'Royal Garden',
            'component_slug' => 'royal-garden',
            'tier_id' => $tier->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseHas('templates', [
            'slug' => 'royal-garden',
            'tier_id' => $tier->id,
        ]);
    }

    public function test_a_template_must_reference_an_existing_tier(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/admin/templates', [
            'name' => 'No Tier',
            'component_slug' => 'no-tier',
            'tier_id' => 9999,
            'status' => 'active',
        ])->assertSessionHasErrors('tier_id');
    }

    protected function makeUser(string $role, string $email = 'admin@example.com'): User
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

    protected function makeTemplate(TemplateTier $tier, array $overrides = []): Template
    {
        return Template::create(array_merge([
            'name' => 'Signature One',
            'slug' => 'signature-one',
            'component_slug' => 'signature-one',
            'tier_id' => $tier->id,
            'status' => 'active',
        ], $overrides));
    }

    protected function makeInvitation(User $user, Template $template): Invitation
    {
        return Invitation::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ]);
    }
}
