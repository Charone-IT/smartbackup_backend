<?php

namespace Tests\Feature\Api\V1\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_the_users_devices_without_token_values(): void
    {
        $user = User::factory()->create();
        $current = $user->createToken('current')->plainTextToken;
        $user->createToken('tablet');

        $response = $this->withToken($current)->getJson('/api/v1/me/devices');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'last_used_at', 'created_at', 'is_current']],
            ]);

        // Token values (hashes) must never be exposed.
        $this->assertStringNotContainsString('token', strtolower(implode(',', array_keys($response->json('data.0')))));
        $this->assertTrue(collect($response->json('data'))->firstWhere('name', 'current')['is_current']);
        $this->assertFalse(collect($response->json('data'))->firstWhere('name', 'tablet')['is_current']);
    }

    public function test_a_user_can_revoke_their_own_device(): void
    {
        $user = User::factory()->create();
        $current = $user->createToken('current')->plainTextToken;
        $target = $user->createToken('tablet')->accessToken;

        $this->withToken($current)
            ->deleteJson("/api/v1/me/devices/{$target->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $target->id]);
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_a_user_cannot_revoke_another_users_device(): void
    {
        $alex = User::factory()->create();
        $alexToken = $alex->createToken('alex-device')->plainTextToken;

        $blake = User::factory()->create();
        $blakeToken = $blake->createToken('blake-device')->accessToken;

        $this->withToken($alexToken)
            ->deleteJson("/api/v1/me/devices/{$blakeToken->id}")
            ->assertNotFound()
            ->assertJsonPath('code', 'RESOURCE_NOT_FOUND');

        // Blake's token is untouched.
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $blakeToken->id]);
    }

    public function test_revoking_a_missing_device_returns_not_found(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('current')->plainTextToken;

        $this->withToken($token)
            ->deleteJson('/api/v1/me/devices/999999')
            ->assertNotFound()
            ->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    public function test_devices_require_authentication(): void
    {
        $this->getJson('/api/v1/me/devices')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }
}
