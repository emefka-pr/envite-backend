<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PremiumGatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_template_can_be_published(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate(['is_premium' => false]);
        $invitation = $this->makeInvitation($customer, $template);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertRedirect();

        $this->assertTrue($invitation->refresh()->is_published);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_premium_template_cannot_be_published_without_a_paid_order(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate(['is_premium' => true, 'price' => 150000, 'slug' => 'premium-one']);
        $invitation = $this->makeInvitation($customer, $template);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertSessionHasErrors('invitation');

        $this->assertFalse($invitation->refresh()->is_published);
    }

    public function test_premium_template_can_be_published_after_order_is_paid(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate(['is_premium' => true, 'price' => 150000, 'slug' => 'premium-one']);
        $invitation = $this->makeInvitation($customer, $template);

        Order::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'template_id' => $template->id,
            'amount' => 150000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($invitation->refresh()->is_published);
    }

    public function test_admin_can_override_and_publish_a_premium_invitation(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate(['is_premium' => true, 'price' => 150000, 'slug' => 'premium-one']);
        $invitation = $this->makeInvitation($customer, $template);

        $this->actingAs($admin)
            ->put("/admin/invitations/{$invitation->id}/publish", ['is_published' => true])
            ->assertRedirect();

        $this->assertTrue($invitation->refresh()->is_published);
    }

    public function test_violation_is_reported_by_the_service_not_the_controller(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate(['is_premium' => true, 'price' => 150000, 'slug' => 'premium-one']);
        $this->makeInvitation($customer, $template);

        $this->expectException(ValidationException::class);

        app(InvitationService::class)->setPublishedForUser($customer, true);
    }

    public function test_switching_to_premium_creates_one_pending_order(): void
    {
        $customer = $this->makeUser('customer');
        $free = $this->makeTemplate(['is_premium' => false]);
        $premium = $this->makeTemplate([
            'slug' => 'premium-one',
            'component_slug' => 'premium-one',
            'is_premium' => true,
            'price' => 150000,
        ]);
        $invitation = $this->makeInvitation($customer, $free);

        // Save the same premium template twice: only one pending order appears.
        $this->actingAs($customer)->put('/invitation', ['template_id' => $premium->id])->assertRedirect();
        $this->actingAs($customer)->put('/invitation', ['template_id' => $premium->id])->assertRedirect();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', [
            'invitation_id' => $invitation->id,
            'template_id' => $premium->id,
            'status' => 'pending',
        ]);
    }

    public function test_free_template_never_creates_an_order(): void
    {
        $customer = $this->makeUser('customer');
        $first = $this->makeTemplate(['is_premium' => false]);
        $second = $this->makeTemplate([
            'slug' => 'another-free',
            'component_slug' => 'another-free',
            'is_premium' => false,
        ]);
        $this->makeInvitation($customer, $first);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $second->id])->assertRedirect();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_switching_to_unpaid_premium_unpublishes_a_live_invitation(): void
    {
        $customer = $this->makeUser('customer');
        $free = $this->makeTemplate(['is_premium' => false]);
        $premium = $this->makeTemplate([
            'slug' => 'premium-one',
            'component_slug' => 'premium-one',
            'is_premium' => true,
            'price' => 150000,
        ]);
        $invitation = $this->makeInvitation($customer, $free, ['is_published' => true]);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $premium->id])->assertRedirect();

        $this->assertFalse($invitation->refresh()->is_published);
    }

    public function test_switching_to_a_paid_premium_template_keeps_the_invitation_published(): void
    {
        $customer = $this->makeUser('customer');
        $free = $this->makeTemplate(['is_premium' => false]);
        $premium = $this->makeTemplate([
            'slug' => 'premium-one',
            'component_slug' => 'premium-one',
            'is_premium' => true,
            'price' => 150000,
        ]);
        $invitation = $this->makeInvitation($customer, $free, ['is_published' => true]);

        Order::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'template_id' => $premium->id,
            'amount' => 150000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $premium->id])->assertRedirect();

        $this->assertTrue($invitation->refresh()->is_published);
    }

    public function test_admin_can_mark_an_order_paid_and_unlock_publishing(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate(['is_premium' => true, 'price' => 150000, 'slug' => 'premium-one']);
        $invitation = $this->makeInvitation($customer, $template);

        $order = Order::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'template_id' => $template->id,
            'amount' => 150000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put("/admin/orders/{$order->id}/status", ['status' => 'paid', 'payment_method' => 'transfer'])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'paid',
            'payment_method' => 'transfer',
        ]);
        $this->assertNotNull($order->refresh()->paid_at);

        // Publishing is now allowed for the customer.
        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertSessionHasNoErrors();

        $this->assertTrue($invitation->refresh()->is_published);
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
