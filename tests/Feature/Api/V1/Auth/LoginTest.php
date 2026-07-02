<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_valid_credentials_issues_a_token(): void
    {
        $user = User::factory()->create([
            'email' => 'alex@example.com',
            'password' => Hash::make('Str0ngPass1'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'alex@example.com',
            'password' => 'Str0ngPass1',
            'device_name' => 'Pixel 9',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.user.email', 'alex@example.com')
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_login_with_wrong_password_returns_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'alex@example.com',
            'password' => Hash::make('Str0ngPass1'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'alex@example.com',
            'password' => 'wrong-password',
            'device_name' => 'Pixel 9',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_CREDENTIALS');
    }

    public function test_login_with_unknown_email_returns_invalid_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'ghost@example.com',
            'password' => 'whatever12',
            'device_name' => 'Pixel 9',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_CREDENTIALS');
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create([
            'email' => 'limited@example.com',
            'password' => Hash::make('Str0ngPass1'),
        ]);

        $attempt = fn () => $this->postJson('/api/v1/auth/login', [
            'email' => 'limited@example.com',
            'password' => 'wrong-password',
            'device_name' => 'Pixel 9',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $attempt()->assertUnauthorized();
        }

        $attempt()
            ->assertStatus(429)
            ->assertJsonPath('code', 'RATE_LIMITED');
    }
}
