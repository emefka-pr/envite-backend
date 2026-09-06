<?php

namespace Tests\Feature\Admin;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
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

        foreach (['/admin', '/admin/templates', '/admin/invitations', '/admin/users', '/admin/orders'] as $url) {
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
            'is_premium' => '0',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseHas('templates', [
            'name' => 'Rustic Garden',
            'slug' => 'rustic-garden',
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
            'is_premium' => '1',
            'price' => '150000',
            'status' => 'active',
        ])->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseHas('templates', [
            'id' => $template->id,
            'is_premium' => true,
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

        $this->actingAs($admin)->put("/admin/invitations/{$invitation->id}/publish", [
            'is_published' => true,
        ]);

        $this->get("/api/invitations/{$invitation->slug}")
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
        return User::create([
            'name' => 'Test User',
            'email' => $role === 'admin' ? $email : ($email === 'admin@example.com' ? 'customer@example.com' : $email),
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
