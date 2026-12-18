<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_register_and_receive_bearer_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'andi@example.com')
            ->assertJsonPath('data.user.role', 'employee')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['access_token']]);

        $this->assertDatabaseHas('leave_balances', [
            'year' => (int) now()->format('Y'),
            'annual_quota' => 12,
            'used_days' => 0,
        ]);
    }

    public function test_user_can_login_with_valid_credentials_and_fetch_profile(): void
    {
        $user = User::factory()->employee()->create([
            'email' => 'budi@example.com',
            'password' => 'Secret123!',
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'password' => 'Secret123!',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id);

        $token = $loginResponse->json('data.access_token');

        $meResponse = $this->withToken($token)->getJson('/api/v1/auth/me');

        $meResponse->assertOk()
            ->assertJsonPath('data.user.email', 'budi@example.com')
            ->assertJsonPath('data.leave_balance.annual_quota', 12)
            ->assertJsonPath('data.leave_balance.remaining_days', 12);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        User::factory()->employee()->create([
            'email' => 'budi@example.com',
            'password' => 'Secret123!',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'INVALID_CREDENTIALS');
    }

    public function test_oauth_only_account_cannot_login_with_password(): void
    {
        User::factory()->oauthOnly('google-999')->create([
            'email' => 'oauth@example.com',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'oauth@example.com',
            'password' => 'AnyPassword123',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('error_code', 'INVALID_CREDENTIALS');
    }

    public function test_user_can_logout_and_revoke_current_token(): void
    {
        $user = User::factory()->employee()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
