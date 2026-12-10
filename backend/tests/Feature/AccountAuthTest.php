<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_with_a_hashed_password_and_authenticate(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test Customer',
            'email' => 'CUSTOMER@example.com ',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.name', 'Test Customer')
            ->assertJsonPath('user.email', 'customer@example.com')
            ->assertJsonStructure(['token', 'expires_at', 'user' => ['id', 'name', 'email']]);

        $user = User::query()->where('email', 'customer@example.com')->firstOrFail();
        $plainTextToken = $response->json('token');

        $this->assertTrue(Hash::check('a-strong-password', $user->password));
        $this->assertDatabaseHas('api_tokens', [
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainTextToken),
        ]);
        $this->assertDatabaseMissing('api_tokens', ['token_hash' => $plainTextToken]);

        $this->withToken($plainTextToken)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'customer@example.com');
    }

    public function test_customer_can_login_and_logout(): void
    {
        User::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => 'a-strong-password',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'CUSTOMER@example.com',
            'password' => 'a-strong-password',
        ]);
        $response->assertOk();
        $plainTextToken = $response->json('token');

        $this->withToken($plainTextToken)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'You have been signed out.');

        $this->withToken($plainTextToken)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();

        $this->assertDatabaseMissing('api_tokens', [
            'token_hash' => hash('sha256', $plainTextToken),
        ]);
    }

    public function test_login_rejects_an_incorrect_password(): void
    {
        User::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => 'a-strong-password',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'incorrect-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('api_tokens', 0);
    }

    public function test_registration_rejects_passwords_longer_than_the_hashing_limit(): void
    {
        $longPassword = str_repeat('a', 73);

        $this->postJson('/api/auth/register', [
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => $longPassword,
            'password_confirmation' => $longPassword,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_expired_tokens_cannot_access_the_account(): void
    {
        $user = User::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => 'a-strong-password',
        ]);
        $plainTextToken = str_repeat('a', 64);

        ApiToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => now()->subMinute(),
        ]);

        $this->withToken($plainTextToken)
            ->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Your session has expired. Please sign in again.');
    }
}
