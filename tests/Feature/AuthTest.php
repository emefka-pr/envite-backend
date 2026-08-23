<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_customer_and_returns_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Sari Kusuma',
            'email' => 'sari@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'phone' => '08129876543',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['user', 'token']);

        $this->assertDatabaseHas('users', [
            'email' => 'sari@example.com',
            'role' => 'customer',
            'status' => 'active',
        ]);
    }

    public function test_login_returns_token(): void
    {
        User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_login_with_wrong_password_returns_422(): void
    {
        User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'wrong',
        ])->assertStatus(422);
    }

    public function test_login_with_inactive_status_rejected(): void
    {
        User::create([
            'name' => 'Banned',
            'email' => 'banned@example.com',
            'password' => 'password',
            'status' => 'suspended',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'banned@example.com',
            'password' => 'password',
        ])->assertStatus(422);
    }

    public function test_me_returns_authenticated_user(): void
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'customer@example.com');
    }

    public function test_me_rejects_unauthenticated_request(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
    }
}
