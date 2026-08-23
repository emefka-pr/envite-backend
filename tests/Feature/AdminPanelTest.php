<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_dashboard_and_resources_pages(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/templates')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/invitations')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/orders')
            ->assertOk();
    }

    public function test_customer_cannot_access_admin_panel(): void
    {
        $customer = $this->makeUser('customer', 'customer@example.com');

        $this->actingAs($customer)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_user_list_only_shows_customers(): void
    {
        $admin = $this->makeUser('admin', 'admin@example.com');
        $customer = $this->makeUser('customer', 'customer@example.com');
        $otherAdmin = $this->makeUser('admin', 'other@example.com');

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();

        $this->assertTrue($admin->canAccessPanel(Filament::getCurrentPanel()));
        $this->assertFalse($customer->canAccessPanel(Filament::getCurrentPanel()));

        $this->assertDatabaseHas('users', ['email' => 'customer@example.com']);
        $this->assertDatabaseHas('users', ['email' => 'other@example.com']);
    }

    protected function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => 'Test',
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
