<?php

namespace Tests\Feature;

use App\Enums\AiIndexingStatus;
use App\Jobs\DeleteAccount;
use App\Jobs\IndexFileVersion;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\IdempotencyKey;
use App\Models\User;
use App\Services\Files\FileIndexingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_deletion_removes_files_vectors_and_stored_objects(): void
    {
        Storage::fake('local');
        $user = User::factory()->withAiConsent()->create();
        $file = File::factory()->for($user)->create(['mime_type' => 'text/plain', 'category' => 'document']);

        $key = 'backups/'.$user->public_id.'/'.$file->public_id.'/v1/'.Str::random(40);
        Storage::disk('local')->put($key, 'The 2025 budget covers advertising and events.');
        $version = FileVersion::factory()->for($file)->create([
            'storage_key' => $key,
            'server_mime_type' => 'text/plain',
            'ai_status' => AiIndexingStatus::Queued,
        ]);
        $file->forceFill(['latest_version_id' => $version->id])->save();
        (new IndexFileVersion($version->id))->handle(app(FileIndexingService::class));
        $user->createToken('device');

        (new DeleteAccount($user->id))->handle();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('files', ['id' => $file->id]);
        $this->assertDatabaseMissing('file_versions', ['id' => $version->id]);
        $this->assertDatabaseMissing('file_content_indexes', ['file_version_id' => $version->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
        Storage::disk('local')->assertMissing($key);
    }

    public function test_clean_orphaned_storage_removes_only_unreferenced_objects(): void
    {
        Storage::fake('local');

        $referenced = 'backups/user/file/v1/'.Str::random(40);
        Storage::disk('local')->put($referenced, 'kept');
        FileVersion::factory()->create(['storage_key' => $referenced]);

        $orphan = 'backups/user/file/v9/'.Str::random(40);
        Storage::disk('local')->put($orphan, 'orphaned');

        // Advance time so both objects are older than the safety cutoff.
        $this->travel(2)->hours();
        $this->artisan('smartbackup:clean-orphaned-storage')->assertSuccessful();

        Storage::disk('local')->assertExists($referenced);
        Storage::disk('local')->assertMissing($orphan);
    }

    public function test_prune_idempotency_keys_removes_expired_rows(): void
    {
        $expired = IdempotencyKey::create([
            'actor_scope' => 'user:1', 'route_fingerprint' => 'POST /x', 'key_hash' => str_repeat('a', 64),
            'request_hash' => str_repeat('b', 64), 'expires_at' => now()->subDay(),
        ]);
        $valid = IdempotencyKey::create([
            'actor_scope' => 'user:2', 'route_fingerprint' => 'POST /y', 'key_hash' => str_repeat('c', 64),
            'request_hash' => str_repeat('d', 64), 'expires_at' => now()->addDay(),
        ]);

        $this->artisan('smartbackup:prune-idempotency-keys')->assertSuccessful();

        $this->assertDatabaseMissing('idempotency_keys', ['id' => $expired->id]);
        $this->assertDatabaseHas('idempotency_keys', ['id' => $valid->id]);
    }
}
