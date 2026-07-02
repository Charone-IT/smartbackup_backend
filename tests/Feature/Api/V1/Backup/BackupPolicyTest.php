<?php

namespace Tests\Feature\Api\V1\Backup;

use App\Models\BackupPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BackupPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_returns_an_effective_default_policy_and_persists_it_once(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/backup-policy')
            ->assertOk()
            ->assertJsonPath('data.frequency', 'realtime')
            ->assertJsonPath('data.network', 'wifi')
            ->assertJsonPath('data.minimum_battery_percent', 30)
            ->assertJsonPath('data.destination', 'cloud')
            ->assertJsonPath('data.maximum_file_bytes', 524_288_000)
            ->assertJsonPath('data.ai_indexing_enabled', true);

        // A second read must not create a duplicate policy.
        $this->getJson('/api/v1/backup-policy')->assertOk();
        $this->assertSame(1, BackupPolicy::where('user_id', $user->id)->count());
    }

    public function test_put_creates_or_replaces_the_policy(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/backup-policy', [
            'frequency' => 'daily',
            'network' => 'any',
            'minimum_battery_percent' => 50,
            'destination' => 'cloud',
            'maximum_file_bytes' => 1_000_000,
            'included_types' => ['document', 'image'],
            'excluded_paths' => ['/.tmp'],
            'ai_indexing_enabled' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.frequency', 'daily')
            ->assertJsonPath('data.network', 'any')
            ->assertJsonPath('data.minimum_battery_percent', 50)
            ->assertJsonPath('data.ai_indexing_enabled', false)
            ->assertJsonPath('data.included_types', ['document', 'image']);

        $this->assertSame(1, BackupPolicy::where('user_id', $user->id)->count());
        $this->assertDatabaseHas('backup_policies', [
            'user_id' => $user->id,
            'frequency' => 'daily',
            'maximum_file_bytes' => 1_000_000,
        ]);
    }

    public function test_put_validates_input(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/backup-policy', [
            'frequency' => 'hourly',
            'minimum_battery_percent' => 150,
            'maximum_file_bytes' => 0,
            'included_types' => ['spreadsheet'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'frequency',
                'minimum_battery_percent',
                'maximum_file_bytes',
                'included_types.0',
            ]);
    }

    public function test_policies_are_isolated_per_user(): void
    {
        $alex = User::factory()->create();
        Sanctum::actingAs($alex);
        $this->putJson('/api/v1/backup-policy', ['frequency' => 'weekly'])->assertOk();

        $blake = User::factory()->create();
        Sanctum::actingAs($blake);
        $this->getJson('/api/v1/backup-policy')
            ->assertOk()
            ->assertJsonPath('data.frequency', 'realtime');
    }

    public function test_it_requires_authentication(): void
    {
        $this->getJson('/api/v1/backup-policy')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }
}
