<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_sends_a_reset_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'alex@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'alex@example.com'])
            ->assertAccepted();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_does_not_disclose_unknown_accounts(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ghost@example.com'])
            ->assertAccepted();

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'alex@example.com']);
        $user->createToken('existing-session');

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'alex@example.com'])
            ->assertAccepted();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'alex@example.com',
            'password' => 'BrandN3wPass',
            'password_confirmation' => 'BrandN3wPass',
        ])->assertOk();

        $this->assertTrue(Hash::check('BrandN3wPass', $user->fresh()->password));
        // Resetting the password revokes existing sessions.
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_reset_with_an_invalid_token_fails_validation(): void
    {
        User::factory()->create(['email' => 'alex@example.com']);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'not-a-real-token',
            'email' => 'alex@example.com',
            'password' => 'BrandN3wPass',
            'password_confirmation' => 'BrandN3wPass',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_FAILED')
            ->assertJsonValidationErrors(['email']);
    }
}
