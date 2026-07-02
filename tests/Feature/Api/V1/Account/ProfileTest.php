<?php

namespace Tests\Feature\Api\V1\Account;

use App\Jobs\DeleteAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_me_returns_the_authenticated_account(): void
    {
        $user = User::factory()->create(['name' => 'Alex', 'email' => 'alex@example.com']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->public_id)
            ->assertJsonPath('data.email', 'alex@example.com')
            ->assertJsonMissingPath('data.password');
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }

    public function test_profile_update_changes_name_and_grants_consent(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/me', [
            'name' => 'New Name',
            'ai_indexing_consent' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.ai_indexing_consent', true);

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertTrue($user->hasAiConsent());
        $this->assertNotNull($user->ai_consent_at);
    }

    public function test_profile_update_can_revoke_consent(): void
    {
        $user = User::factory()->withAiConsent()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/me', ['ai_indexing_consent' => false])
            ->assertOk()
            ->assertJsonPath('data.ai_indexing_consent', false);

        $user->refresh();
        $this->assertFalse($user->hasAiConsent());
        $this->assertNull($user->ai_consent_at);
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Str0ngPass1')]);
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/me/password', [
            'current_password' => 'wrong-password',
            'password' => 'BrandN3wPass',
            'password_confirmation' => 'BrandN3wPass',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        $this->assertTrue(Hash::check('Str0ngPass1', $user->fresh()->password));
    }

    public function test_password_change_updates_the_password_and_revokes_other_tokens(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Str0ngPass1')]);
        $current = $user->createToken('current')->plainTextToken;
        $user->createToken('other');

        $this->withToken($current)->patchJson('/api/v1/me/password', [
            'current_password' => 'Str0ngPass1',
            'password' => 'BrandN3wPass',
            'password_confirmation' => 'BrandN3wPass',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('BrandN3wPass', $user->fresh()->password));
        // The current token survives; the other is revoked.
        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame('current', $user->tokens()->first()->name);
    }

    public function test_account_deletion_requires_password_and_queues_the_job(): void
    {
        Queue::fake();
        $user = User::factory()->create(['password' => Hash::make('Str0ngPass1')]);
        $user->createToken('device');
        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/me', ['current_password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        Queue::assertNotPushed(DeleteAccount::class);

        $this->deleteJson('/api/v1/me', ['current_password' => 'Str0ngPass1'])
            ->assertAccepted();

        $this->assertSame(0, $user->tokens()->count());
        Queue::assertPushed(DeleteAccount::class, fn (DeleteAccount $job) => $job->userId === $user->id);
    }

    public function test_account_deletion_job_removes_the_user(): void
    {
        $user = User::factory()->create();
        $user->createToken('device');

        (new DeleteAccount($user->id))->handle();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
    }
}
