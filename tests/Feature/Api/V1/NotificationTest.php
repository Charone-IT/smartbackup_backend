<?php

namespace Tests\Feature\Api\V1;

use App\Enums\AiIndexingStatus;
use App\Jobs\IndexFileVersion;
use App\Models\BackupSession;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\User;
use App\Services\Files\FileIndexingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function seedNotification(User $user, string $type = 'file_indexed', bool $read = false): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => $type,
            'data' => ['event' => $type, 'message' => 'msg'],
            'read_at' => $read ? now() : null,
        ]);
    }

    public function test_it_lists_notifications_with_unread_count(): void
    {
        $user = User::factory()->create();
        $this->seedNotification($user);
        $this->seedNotification($user);
        $this->seedNotification($user, read: true);
        $this->seedNotification(User::factory()->create()); // another user

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.unread_count', 2)
            ->assertJsonStructure(['data' => [['id', 'type', 'data', 'read', 'read_at', 'created_at']]]);
    }

    public function test_it_filters_unread(): void
    {
        $user = User::factory()->create();
        $this->seedNotification($user);
        $this->seedNotification($user, read: true);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/notifications?filter[unread]=true')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_it_marks_a_notification_read_and_unread(): void
    {
        $user = User::factory()->create();
        $notification = $this->seedNotification($user);
        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/notifications/{$notification->id}", ['read' => true])
            ->assertOk()
            ->assertJsonPath('data.read', true);
        $this->assertNotNull($notification->fresh()->read_at);

        $this->patchJson("/api/v1/notifications/{$notification->id}", ['read' => false])
            ->assertOk()
            ->assertJsonPath('data.read', false);
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_it_marks_all_read(): void
    {
        $user = User::factory()->create();
        $this->seedNotification($user);
        $this->seedNotification($user);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/notifications/mark-all-read')->assertNoContent();

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_it_deletes_a_notification(): void
    {
        $user = User::factory()->create();
        $notification = $this->seedNotification($user);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/notifications/{$notification->id}")->assertNoContent();
        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    public function test_a_user_cannot_touch_another_users_notification(): void
    {
        $notification = $this->seedNotification(User::factory()->create());
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson("/api/v1/notifications/{$notification->id}", ['read' => true])->assertNotFound();
        $this->deleteJson("/api/v1/notifications/{$notification->id}")->assertNotFound();
        $this->assertDatabaseHas('notifications', ['id' => $notification->id]);
    }

    public function test_notifications_require_authentication(): void
    {
        $this->getJson('/api/v1/notifications')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }

    public function test_indexing_success_notifies_the_user(): void
    {
        Storage::fake('local');
        $user = User::factory()->withAiConsent()->create();
        $file = File::factory()->for($user)->create(['mime_type' => 'text/plain', 'category' => 'document']);

        $key = 'backups/'.$user->public_id.'/'.$file->public_id.'/v1/'.Str::random(40);
        Storage::disk('local')->put($key, 'The 2025 marketing budget covers advertising and events.');
        $version = FileVersion::factory()->for($file)->create([
            'version_number' => 1,
            'storage_key' => $key,
            'server_mime_type' => 'text/plain',
            'ai_status' => AiIndexingStatus::Queued,
        ]);
        $file->latest_version_id = $version->id;
        $file->save();

        (new IndexFileVersion($version->id))->handle(app(FileIndexingService::class));

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'file_indexed',
        ]);
    }

    public function test_completing_a_backup_notifies_the_user(): void
    {
        $user = User::factory()->create();
        $session = BackupSession::factory()->for($user)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/backup-sessions/{$session->public_id}/complete")->assertAccepted();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'backup_completed',
        ]);
    }

    public function test_restoring_a_version_notifies_the_user(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $file = File::factory()->for($user)->create();

        $key = 'backups/'.$user->public_id.'/'.$file->public_id.'/v1/'.Str::random(40);
        Storage::disk('local')->put($key, 'original contents');
        $version = FileVersion::factory()->for($file)->create(['version_number' => 1, 'storage_key' => $key]);
        $file->latest_version_id = $version->id;
        $file->version_count = 1;
        $file->save();

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/files/{$file->public_id}/versions/{$version->public_id}/restore")
            ->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'restore_completed',
        ]);
    }
}
