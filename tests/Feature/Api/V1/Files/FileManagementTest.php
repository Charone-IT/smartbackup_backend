<?php

namespace Tests\Feature\Api\V1\Files;

use App\Jobs\PurgeFile;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FileManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function makeFile(User $user, string $name = 'report.pdf', string $content = 'body'): File
    {
        $file = File::factory()->for($user)->create([
            'name' => $name,
            'relative_path' => '/Documents/'.$name,
        ]);

        $key = 'backups/'.$user->public_id.'/'.$file->public_id.'/v1/'.Str::random(40);
        Storage::disk('local')->put($key, $content);

        $version = FileVersion::factory()->for($file)->create([
            'version_number' => 1,
            'storage_key' => $key,
            'original_name' => $name,
            'size_bytes' => strlen($content),
        ]);

        $file->latest_version_id = $version->id;
        $file->version_count = 1;
        $file->save();

        return $file->refresh();
    }

    public function test_index_lists_only_the_users_active_files(): void
    {
        $user = User::factory()->create();
        $this->makeFile($user, 'a.pdf');
        $this->makeFile($user, 'b.pdf');
        $trashed = $this->makeFile($user, 'c.pdf');
        $trashed->delete();
        $this->makeFile(User::factory()->create(), 'other.pdf');

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/files')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.pagination.total', 2);

        $this->getJson('/api/v1/files?filter[trash]=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.trashed', true);
    }

    public function test_show_returns_a_file_and_hides_other_users_files(): void
    {
        $user = User::factory()->create();
        $file = $this->makeFile($user);
        $other = $this->makeFile(User::factory()->create());

        Sanctum::actingAs($user);

        $this->getJson("/api/v1/files/{$file->public_id}")
            ->assertOk()
            ->assertJsonPath('data.id', $file->public_id)
            ->assertJsonMissingPath('data.storage_key');

        $this->getJson("/api/v1/files/{$other->public_id}")->assertNotFound();
    }

    public function test_update_renames_and_rejects_traversal(): void
    {
        $user = User::factory()->create();
        $file = $this->makeFile($user);
        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/files/{$file->public_id}", [
            'name' => 'renamed.pdf',
            'relative_path' => '/Archive/renamed.pdf',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'renamed.pdf')
            ->assertJsonPath('data.relative_path', '/Archive/renamed.pdf');

        $this->patchJson("/api/v1/files/{$file->public_id}", [
            'relative_path' => '/a/../../etc',
        ])->assertUnprocessable()->assertJsonValidationErrors(['relative_path']);
    }

    public function test_trash_and_restore(): void
    {
        $user = User::factory()->create();
        $file = $this->makeFile($user);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/files/{$file->public_id}")->assertNoContent();
        $this->assertSoftDeleted('files', ['id' => $file->id]);
        $this->getJson('/api/v1/files')->assertJsonCount(0, 'data');

        $this->postJson("/api/v1/files/{$file->public_id}/restore")
            ->assertOk()
            ->assertJsonPath('data.trashed', false);
        $this->getJson('/api/v1/files')->assertJsonCount(1, 'data');
    }

    public function test_purge_queues_permanent_deletion(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $file = $this->makeFile($user);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/files/{$file->public_id}/purge")->assertAccepted();

        Queue::assertPushed(PurgeFile::class, fn (PurgeFile $job) => $job->fileId === $file->id);
    }

    public function test_purge_job_deletes_metadata_and_objects(): void
    {
        $user = User::factory()->create();
        $file = $this->makeFile($user);
        $key = $file->latestVersion->storage_key;

        (new PurgeFile($file->id))->handle();

        Storage::disk('local')->assertMissing($key);
        $this->assertDatabaseMissing('files', ['id' => $file->id]);
        $this->assertDatabaseMissing('file_versions', ['file_id' => $file->id]);
    }

    public function test_download_streams_the_current_version(): void
    {
        $user = User::factory()->create();
        $file = $this->makeFile($user, 'report.pdf', 'secret contents');
        Sanctum::actingAs($user);

        $response = $this->get("/api/v1/files/{$file->public_id}/download");

        $response->assertOk();
        $this->assertSame('secret contents', $response->streamedContent());

        // Another user cannot download it.
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/files/{$file->public_id}/download")->assertNotFound();
    }

    public function test_files_require_authentication(): void
    {
        $this->getJson('/api/v1/files')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }
}
