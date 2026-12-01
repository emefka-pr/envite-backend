<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesTemplateTiers;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use CreatesTemplateTiers;
    use RefreshDatabase;

    public function test_admin_can_view_audit_logs(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');

        $this->actingAs($admin)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/audit-logs'));
    }

    public function test_customer_cannot_view_audit_logs(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($customer)->get('/admin/audit-logs')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_for_audit_logs(): void
    {
        $this->get('/admin/audit-logs')->assertRedirect(route('login'));
    }

    public function test_user_status_change_is_audited(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($admin)
            ->put("/admin/users/{$customer->id}/status", ['status' => 'suspended'])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user.status_updated',
            'target_type' => User::class,
            'target_id' => $customer->id,
        ]);
    }

    public function test_order_status_change_is_audited(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $template = $this->makeTemplate();
        $order = Order::create([
            'user_id' => $customer->id,
            'template_id' => $template->id,
            'amount' => 150000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put("/admin/orders/{$order->id}/status", ['status' => 'paid', 'payment_method' => 'transfer'])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'order.status_updated',
            'target_type' => Order::class,
            'target_id' => $order->id,
        ]);
    }

    public function test_admin_publish_invitation_is_audited(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $invitation = $this->makeInvitationFor($customer, ['is_published' => false]);

        $this->actingAs($admin)
            ->put("/admin/invitations/{$invitation->id}/publish", ['is_published' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'invitation.publish_updated',
            'target_type' => Invitation::class,
            'target_id' => $invitation->id,
        ]);
    }

    public function test_audit_log_never_stores_password_values(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($admin)
            ->put("/admin/users/{$customer->id}", [
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'role' => 'customer',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect();

        $log = AuditLog::where('action', 'user.updated')->first();
        $this->assertNotNull($log);

        $payload = json_encode([$log->old_values, $log->new_values]);
        $this->assertStringNotContainsString('NewPassword', $payload);
        $this->assertStringNotContainsString('password', $payload);
    }

    public function test_template_create_is_audited(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');

        $this->actingAs($admin)
            ->post('/admin/templates', [
                'name' => 'Audit Test Template',
                'component_slug' => 'audit-test',
                'category' => 'test',
                'tier_id' => $this->freeTier()->id,
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseHas('admin_audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'template.created',
            'target_type' => Template::class,
        ]);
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
            'name' => 'Classic',
            'slug' => 'classic',
            'component_slug' => 'classic',
            'tier_id' => $this->freeTier()->id,
            'status' => 'active',
        ]);
    }

    protected function makeInvitationFor(User $customer, array $overrides = []): Invitation
    {
        return Invitation::create(array_merge([
            'user_id' => $customer->id,
            'template_id' => $this->makeTemplate()->id,
            'slug' => 'test-invitation',
            'groom_name' => 'Budi',
            'bride_name' => 'Siti',
            'is_published' => false,
        ], $overrides));
    }
}
