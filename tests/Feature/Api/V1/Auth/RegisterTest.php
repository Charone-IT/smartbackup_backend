<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Alex Johnson',
            'email' => 'alex@example.com',
            'password' => 'Str0ngPass1',
            'password_confirmation' => 'Str0ngPass1',
            'device_name' => "Alex's Android phone",
            'ai_indexing_consent' => true,
        ], $overrides);
    }

    public function test_registration_creates_a_user_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', $this->payload());

        $response
            ->assertCreated()
            ->assertJsonPath('data.user.name', 'Alex Johnson')
            ->assertJsonPath('data.user.email', 'alex@example.com')
            ->assertJsonPath('data.user.ai_indexing_consent', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure([
                'data' => ['user' => ['id', 'name', 'email', 'ai_indexing_consent'], 'token', 'token_type'],
                'meta' => ['request_id'],
            ]);

        $this->assertNotEmpty($response->json('data.token'));

        $user = User::firstWhere('email', 'alex@example.com');
        $this->assertNotNull($user);
        $this->assertTrue($user->hasAiConsent());
        $this->assertNotNull($user->ai_consent_at);
        $this->assertNotNull($user->public_id);
        $this->assertTrue(Hash::check('Str0ngPass1', $user->password));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_registration_without_consent_leaves_consent_disabled(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['ai_indexing_consent' => false]))
            ->assertCreated()
            ->assertJsonPath('data.user.ai_indexing_consent', false);

        $user = User::firstWhere('email', 'alex@example.com');
        $this->assertFalse($user->hasAiConsent());
        $this->assertNull($user->ai_consent_at);
    }

    public function test_registration_validates_input(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload([
            'email' => 'not-an-email',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_registration_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'alex@example.com']);

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}
