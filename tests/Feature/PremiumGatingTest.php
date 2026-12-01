<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\TemplateTier;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesTemplateTiers;
use Tests\TestCase;

class PremiumGatingTest extends TestCase
{
    use CreatesTemplateTiers;
    use RefreshDatabase;

    public function test_free_tier_template_can_be_published(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplate(['slug' => 'free-one', 'component_slug' => 'free-one']);
        $invitation = $this->makeInvitation($customer, $template);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertRedirect();

        $this->assertTrue($invitation->refresh()->is_published);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_paid_tier_template_cannot_be_published_without_a_paid_order(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplateOnTier($this->paidTier(), 'signature-one');
        $invitation = $this->makeInvitation($customer, $template);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertSessionHasErrors('invitation');

        $this->assertFalse($invitation->refresh()->is_published);
    }

    public function test_paid_tier_template_can_be_published_after_order_is_paid(): void
    {
        $customer = $this->makeUser('customer');
        $tier = $this->paidTier();
        $template = $this->makeTemplateOnTier($tier, 'signature-one');
        $invitation = $this->makeInvitation($customer, $template);

        $this->paidOrder($invitation, $template, $tier);

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($invitation->refresh()->is_published);
    }

    public function test_admin_can_override_and_publish_a_paid_tier_invitation(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplateOnTier($this->paidTier(), 'signature-one');
        $invitation = $this->makeInvitation($customer, $template);

        $this->actingAs($admin)
            ->put("/admin/invitations/{$invitation->id}/publish", ['is_published' => true])
            ->assertRedirect();

        $this->assertTrue($invitation->refresh()->is_published);
    }

    public function test_violation_is_reported_by_the_service_not_the_controller(): void
    {
        $customer = $this->makeUser('customer');
        $template = $this->makeTemplateOnTier($this->paidTier(), 'signature-one');
        $this->makeInvitation($customer, $template);

        $this->expectException(ValidationException::class);

        app(InvitationService::class)->setPublishedForUser($customer, true);
    }

    public function test_switching_to_a_paid_tier_creates_one_pending_order(): void
    {
        $customer = $this->makeUser('customer');
        $free = $this->makeTemplate(['slug' => 'free-one', 'component_slug' => 'free-one']);
        $paid = $this->makeTemplateOnTier($this->paidTier(), 'signature-one');
        $invitation = $this->makeInvitation($customer, $free);

        // Save the same template twice: only one pending order appears.
        $this->actingAs($customer)->put('/invitation', ['template_id' => $paid->id])->assertRedirect();
        $this->actingAs($customer)->put('/invitation', ['template_id' => $paid->id])->assertRedirect();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', [
            'invitation_id' => $invitation->id,
            'template_id' => $paid->id,
            'status' => 'pending',
            'tier_name' => 'Signature',
            'tier_level' => 1,
        ]);
    }

    public function test_free_tier_never_creates_an_order(): void
    {
        $customer = $this->makeUser('customer');
        $first = $this->makeTemplate(['slug' => 'free-one', 'component_slug' => 'free-one']);
        $second = $this->makeTemplate(['slug' => 'free-two', 'component_slug' => 'free-two']);
        $this->makeInvitation($customer, $first);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $second->id])->assertRedirect();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_switching_to_an_unpaid_tier_unpublishes_a_live_invitation(): void
    {
        $customer = $this->makeUser('customer');
        $free = $this->makeTemplate(['slug' => 'free-one', 'component_slug' => 'free-one']);
        $paid = $this->makeTemplateOnTier($this->paidTier(), 'signature-one');
        $invitation = $this->makeInvitation($customer, $free, ['is_published' => true]);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $paid->id])->assertRedirect();

        $this->assertFalse($invitation->refresh()->is_published);
    }

    public function test_switching_to_a_paid_tier_template_keeps_the_invitation_published(): void
    {
        $customer = $this->makeUser('customer');
        $tier = $this->paidTier();
        $free = $this->makeTemplate(['slug' => 'free-one', 'component_slug' => 'free-one']);
        $paid = $this->makeTemplateOnTier($tier, 'signature-one');
        $invitation = $this->makeInvitation($customer, $free, ['is_published' => true]);

        $this->paidOrder($invitation, $paid, $tier);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $paid->id])->assertRedirect();

        $this->assertTrue($invitation->refresh()->is_published);
    }

    public function test_one_payment_unlocks_another_template_in_the_same_tier(): void
    {
        $customer = $this->makeUser('customer');
        $tier = $this->paidTier();
        $first = $this->makeTemplateOnTier($tier, 'signature-one');
        $second = $this->makeTemplateOnTier($tier, 'signature-two');
        $invitation = $this->makeInvitation($customer, $first, ['is_published' => true]);

        $this->paidOrder($invitation, $first, $tier);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $second->id])->assertRedirect();

        $this->assertTrue($invitation->refresh()->is_published);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_a_paid_higher_tier_unlocks_lower_tiers_without_a_new_order(): void
    {
        $customer = $this->makeUser('customer');
        $exclusive = $this->paidTier(2, 250000, 'exclusive');
        $signature = $this->paidTier(1, 150000, 'signature');
        $premiumTemplate = $this->makeTemplateOnTier($exclusive, 'exclusive-one');
        $cheaperTemplate = $this->makeTemplateOnTier($signature, 'signature-one');
        $invitation = $this->makeInvitation($customer, $premiumTemplate, ['is_published' => true]);

        $this->paidOrder($invitation, $premiumTemplate, $exclusive);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $cheaperTemplate->id])->assertRedirect();

        $this->assertTrue($invitation->refresh()->is_published);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_a_paid_lower_tier_does_not_unlock_a_higher_tier(): void
    {
        $customer = $this->makeUser('customer');
        $signature = $this->paidTier(1, 150000, 'signature');
        $exclusive = $this->paidTier(2, 250000, 'exclusive');
        $cheaper = $this->makeTemplateOnTier($signature, 'signature-one');
        $premium = $this->makeTemplateOnTier($exclusive, 'exclusive-one');
        $invitation = $this->makeInvitation($customer, $cheaper, ['is_published' => true]);

        $this->paidOrder($invitation, $cheaper, $signature);

        $this->actingAs($customer)->put('/invitation', ['template_id' => $premium->id])->assertRedirect();

        $this->assertFalse($invitation->refresh()->is_published);
        $this->assertDatabaseHas('orders', [
            'invitation_id' => $invitation->id,
            'template_id' => $premium->id,
            'status' => 'pending',
            'tier_level' => 2,
        ]);
    }

    public function test_switching_to_a_free_template_expires_a_pending_order(): void
    {
        $customer = $this->makeUser('customer');
        $free = $this->makeTemplate(['slug' => 'free-one', 'component_slug' => 'free-one']);
        $paid = $this->makeTemplateOnTier($this->paidTier(), 'signature-one');
        $invitation = $this->makeInvitation($customer, $free);

        // Opting into the paid tier opens a pending order...
        $this->actingAs($customer)->put('/invitation', ['template_id' => $paid->id])->assertRedirect();

        // ...and leaving it before paying must not leave that order behind.
        $this->actingAs($customer)->put('/invitation', ['template_id' => $free->id])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'invitation_id' => $invitation->id,
            'status' => 'expired',
        ]);
    }

    public function test_admin_can_mark_an_order_paid_and_unlock_publishing(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer');
        $tier = $this->paidTier();
        $template = $this->makeTemplateOnTier($tier, 'signature-one');
        $invitation = $this->makeInvitation($customer, $template);

        $order = Order::create([
            'user_id' => $customer->id,
            'invitation_id' => $invitation->id,
            'template_id' => $template->id,
            'tier_name' => $tier->name,
            'tier_level' => $tier->level,
            'amount' => $tier->price,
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

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertSessionHasNoErrors();

        $this->assertTrue($invitation->refresh()->is_published);
    }

    public function test_manual_payment_flow_pending_order_cannot_publish_until_admin_marks_paid(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer');
        $tier = $this->paidTier();
        $free = $this->makeTemplate(['slug' => 'free-one', 'component_slug' => 'free-one']);
        $paid = $this->makeTemplateOnTier($tier, 'signature-one');
        $invitation = $this->makeInvitation($customer, $free);

        // Customer memilih template premium → sistem membuat order pending (manual, bukan checkout otomatis).
        $this->actingAs($customer)->put('/invitation', ['template_id' => $paid->id])->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'invitation_id' => $invitation->id,
            'status' => 'pending',
        ]);

        // Sebelum admin konfirmasi pembayaran manual, publish harus ditolak.
        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertSessionHasErrors('invitation');

        $order = Order::where('invitation_id', $invitation->id)->firstOrFail();

        // Admin konfirmasi pembayaran manual (transfer) di panel.
        $this->actingAs($admin)
            ->put("/admin/orders/{$order->id}/status", ['status' => 'paid', 'payment_method' => 'transfer'])
            ->assertRedirect();

        $this->actingAs($customer)
            ->put('/invitation/publish', ['is_published' => true])
            ->assertSessionHasNoErrors();

        $this->assertTrue($invitation->refresh()->is_published);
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
        $tierId = $overrides['tier_id'] ?? $this->freeTier()->id;
        unset($overrides['tier_id']);

        return Template::create(array_merge([
            'name' => 'Classic Elegant',
            'slug' => 'classic-elegant',
            'component_slug' => 'classic-elegant',
            'status' => 'active',
            'tier_id' => $tierId,
        ], $overrides));
    }

    protected function makeTemplateOnTier(TemplateTier $tier, string $slug): Template
    {
        return $this->makeTemplate([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'component_slug' => $slug,
            'tier_id' => $tier->id,
        ]);
    }

    protected function paidOrder(Invitation $invitation, Template $template, TemplateTier $tier): Order
    {
        return Order::create([
            'user_id' => $invitation->user_id,
            'invitation_id' => $invitation->id,
            'template_id' => $template->id,
            'tier_name' => $tier->name,
            'tier_level' => $tier->level,
            'amount' => $tier->price,
            'status' => 'paid',
            'paid_at' => now(),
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
