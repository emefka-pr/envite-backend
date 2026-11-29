<?php

namespace Tests\Feature\Admin;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesTemplateTiers;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use CreatesTemplateTiers;
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_admin_panel(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_admin_can_access_dashboard_and_all_pages(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');

        foreach (['/admin', '/admin/templates', '/admin/templates/create', '/admin/tiers', '/admin/tiers/create', '/admin/invitations', '/admin/users', '/admin/orders'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_admin_dashboard_shows_metrics(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $this->makeInvitationFor($customer, ['is_published' => true]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertInertia(fn ($page) => $page
                ->component('admin/dashboard')
                ->where('metrics.total_customers', 1)
                ->where('metrics.published_invitations', 1));
    }

    public function test_admin_can_create_template(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->post('/admin/templates', [
            'name' => 'Rustic Garden',
            'component_slug' => 'rustic-garden',
            'category' => 'rustic',
            'tier_id' => $this->paidTier()->id,
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseHas('templates', [
            'name' => 'Rustic Garden',
            'slug' => 'rustic-garden',
            'tier_id' => $this->paidTier()->id,
        ]);
    }

    public function test_admin_can_update_template(): void
    {
        $admin = $this->makeUser('admin');
        $template = $this->makeTemplate();

        $this->actingAs($admin)->put("/admin/templates/{$template->id}", [
            'name' => 'Classic Elegant',
            'slug' => $template->slug,
            'component_slug' => $template->component_slug,
            'category' => 'classic',
            'tier_id' => $this->paidTier(2, 250000, 'exclusive')->id,
            'status' => 'active',
        ])->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseHas('templates', [
            'id' => $template->id,
            'tier_id' => $this->paidTier(2, 250000, 'exclusive')->id,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_delete_template(): void
    {
        $admin = $this->makeUser('admin');
        $template = $this->makeTemplate();

        $this->actingAs($admin)->delete("/admin/templates/{$template->id}")
            ->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseMissing('templates', ['id' => $template->id]);
    }

    public function test_admin_can_publish_invitation(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitationFor($customer, ['is_published' => false]);

        $this->actingAs($admin)->put("/admin/invitations/{$invitation->id}/publish", [
            'is_published' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'is_published' => true,
        ]);
    }

    public function test_published_invitation_is_visible_via_public_api(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitationFor($customer, ['is_published' => false]);

        $this->get("/api/invitations/{$invitation->slug}")->assertStatus(404);

        $guest = $invitation->guests()->create([
            'name' => 'Andi',
            'slug_code' => 'andi-token',
        ]);

        $this->actingAs($admin)->put("/admin/invitations/{$invitation->id}/publish", [
            'is_published' => true,
        ]);

        $this->get("/api/invitations/{$invitation->slug}?to={$guest->slug_code}")
            ->assertStatus(200)
            ->assertJsonPath('groom_name', 'Budi');
    }

    public function test_admin_can_suspend_customer(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($admin)->put("/admin/users/{$customer->id}/status", [
            'status' => 'suspended',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'status' => 'suspended',
        ]);
    }

    public function test_admin_can_list_all_users_with_role(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/users')
                ->has('users.data', 2)
                ->where('users.data', function ($data) {
                    $roles = collect($data)->pluck('role')->sort()->values()->all();

                    return $roles === ['admin', 'customer'];
                }));
    }

    public function test_admin_can_promote_customer_to_admin(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($admin)->put("/admin/users/{$customer->id}", [
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'role' => 'admin',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_update_user_profile(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($admin)->put("/admin/users/{$customer->id}", [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'phone' => '08987654321',
            'role' => 'customer',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'phone' => '08987654321',
            'role' => 'customer',
        ]);
    }

    public function test_admin_can_update_user_password(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($admin)->put("/admin/users/{$customer->id}", [
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'role' => $customer->role,
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-secret-password', $customer->fresh()->password));
    }

    public function test_admin_update_without_password_keeps_current_password(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $originalHash = $customer->password;

        $this->actingAs($admin)->put("/admin/users/{$customer->id}", [
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'role' => $customer->role,
        ])->assertRedirect();

        $this->assertSame($originalHash, $customer->fresh()->password);
    }

    public function test_admin_update_rejects_mismatched_password(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($admin)->put("/admin/users/{$customer->id}", [
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'role' => $customer->role,
            'password' => 'new-secret-password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role' => 'customer',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_suspend_self(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->put("/admin/users/{$admin->id}/status", [
            'status' => 'suspended',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'status' => 'active',
        ]);
    }

    public function test_last_admin_cannot_be_suspended(): void
    {
        $admin = $this->makeUser('admin');
        $actor = new User(['name' => 'Other Admin']);

        $this->expectException(ValidationException::class);

        app(UserService::class)->setStatus($admin, 'suspended', $actor);
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $admin = $this->makeUser('admin');
        $actor = new User(['name' => 'Other Admin']);

        $this->expectException(ValidationException::class);

        app(UserService::class)->update($admin, [
            'name' => $admin->name,
            'email' => $admin->email,
            'phone' => $admin->phone,
            'role' => 'customer',
        ], $actor);
    }

    public function test_admin_can_list_orders_with_filter(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $template = $this->makeTemplate();

        Order::create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'amount' => 150000,
            'status' => 'paid',
            'payment_method' => 'manual',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin/orders?status=paid')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/orders')
                ->where('filter', 'paid')
                ->where('orders.data.0.status', 'paid'));
    }

    public function test_admin_can_view_invitation_detail_with_rsvps(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitationFor($customer, ['is_published' => true]);

        $invitation->rsvps()->create([
            'name' => 'Andi',
            'attendance' => 'hadir',
            'guests' => 2,
            'message' => 'Selamat menempuh hidup baru.',
        ]);

        $this->actingAs($admin)
            ->get("/admin/invitations/{$invitation->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/invitations/show')
                ->where('invitation.id', $invitation->id)
                ->where('invitation.customer_name', $customer->name)
                ->where('summary.hadir', 1)
                ->where('summary.attending_guests', 2)
                ->has('rsvps.data', 1)
                ->where('rsvps.data.0.name', 'Andi'));
    }

    public function test_admin_can_filter_invitation_rsvps(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitationFor($customer);

        $invitation->rsvps()->create(['name' => 'Andi', 'attendance' => 'hadir']);
        $invitation->rsvps()->create(['name' => 'Budi', 'attendance' => 'tidak_hadir']);

        $this->actingAs($admin)
            ->get("/admin/invitations/{$invitation->id}?attendance=tidak_hadir")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filter', 'tidak_hadir')
                ->has('rsvps.data', 1)
                ->where('rsvps.data.0.name', 'Budi'));
    }

    public function test_customer_cannot_view_admin_invitation_detail(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitationFor($customer);

        $this->actingAs($customer)
            ->get("/admin/invitations/{$invitation->id}")
            ->assertForbidden();
    }

    public function test_suspended_customer_cannot_login(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');
        $customer->update(['status' => 'suspended']);

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    protected function makeUser(string $role, string $email = 'admin@example.com'): User
    {
        $u = User::create([
            'name' => 'Test User',
            'email' => $role === 'admin' ? $email : ($email === 'admin@example.com' ? 'customer@example.com' : $email),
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

    protected function makeInvitationFor(User $user, array $overrides = []): Invitation
    {
        return Invitation::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $this->makeTemplate()->id,
            'slug' => 'budi-siti',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
        ], $overrides));
    }
}
