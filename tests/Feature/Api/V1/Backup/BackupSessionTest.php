<?php

namespace Tests\Feature\Api\V1\Backup;

use App\Enums\BackupSessionStatus;
use App\Models\BackupSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BackupSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_opens_a_session(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $clientId = (string) Str::uuid();

        $this->postJson('/api/v1/backup-sessions', [
            'client_session_id' => $clientId,
            'started_at' => '2026-06-30T12:00:00Z',
            'files_discovered' => 12,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.client_session_id', $clientId)
            ->assertJsonPath('data.files_discovered', 12)
            ->assertJsonPath('data.completion_percentage', 0);

        $this->assertDatabaseHas('backup_sessions', [
            'user_id' => $user->id,
            'client_session_id' => $clientId,
            'status' => 'open',
        ]);
    }

    public function test_opening_is_idempotent_on_client_session_id(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $clientId = (string) Str::uuid();

        $first = $this->postJson('/api/v1/backup-sessions', ['client_session_id' => $clientId])
            ->assertCreated()
            ->json('data.id');

        $this->postJson('/api/v1/backup-sessions', ['client_session_id' => $clientId])
            ->assertOk()
            ->assertJsonPath('data.id', $first);

        $this->assertSame(1, BackupSession::where('user_id', $user->id)->count());
    }

    public function test_index_lists_only_the_users_sessions_with_status_filter(): void
    {
        $user = User::factory()->create();
        BackupSession::factory()->for($user)->count(2)->create();
        BackupSession::factory()->for($user)->status(BackupSessionStatus::Completed)->create();
        BackupSession::factory()->create(); // another user

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/backup-sessions')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.pagination.total', 3);

        $this->getJson('/api/v1/backup-sessions?filter[status]=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'completed');
    }

    public function test_show_returns_a_session_and_hides_other_users_sessions(): void
    {
        $user = User::factory()->create();
        $session = BackupSession::factory()->for($user)->create();
        $other = BackupSession::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/v1/backup-sessions/{$session->public_id}")
            ->assertOk()
            ->assertJsonPath('data.id', $session->public_id);

        $this->getJson("/api/v1/backup-sessions/{$other->public_id}")
            ->assertNotFound()
            ->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    public function test_a_session_can_be_completed(): void
    {
        $user = User::factory()->create();
        $session = BackupSession::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/backup-sessions/{$session->public_id}/complete")
            ->assertAccepted()
            ->assertJsonPath('data.status', 'completed');

        $this->assertNotNull($session->fresh()->completed_at);
    }

    public function test_a_session_can_be_cancelled(): void
    {
        $user = User::factory()->create();
        $session = BackupSession::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/backup-sessions/{$session->public_id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_a_failed_session_can_be_retried(): void
    {
        $user = User::factory()->create();
        $session = BackupSession::factory()->for($user)->status(BackupSessionStatus::Failed)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/backup-sessions/{$session->public_id}/retry")
            ->assertAccepted()
            ->assertJsonPath('data.status', 'processing');
    }

    public function test_invalid_transitions_return_conflict(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Retrying an open session is not allowed.
        $open = BackupSession::factory()->for($user)->create();
        $this->postJson("/api/v1/backup-sessions/{$open->public_id}/retry")
            ->assertStatus(409)
            ->assertJsonPath('code', 'CONFLICT');

        // Completing a cancelled session is not allowed.
        $cancelled = BackupSession::factory()->for($user)->status(BackupSessionStatus::Cancelled)->create();
        $this->postJson("/api/v1/backup-sessions/{$cancelled->public_id}/complete")
            ->assertStatus(409)
            ->assertJsonPath('code', 'CONFLICT');
    }

    public function test_a_user_cannot_act_on_another_users_session(): void
    {
        $session = BackupSession::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/backup-sessions/{$session->public_id}/complete")
            ->assertNotFound();

        $this->assertSame('open', $session->fresh()->status->value);
    }

    public function test_it_requires_authentication(): void
    {
        $this->getJson('/api/v1/backup-sessions')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }
}
