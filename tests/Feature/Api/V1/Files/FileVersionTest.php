<?php

namespace Tests\Feature\Api\V1\Files;

use App\Jobs\DeleteStoredFile;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FileVersionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function addVersion(File $file, int $number, string $content): FileVersion
    {
        $key = 'backups/'.$file->user->public_id.'/'.$file->public_id.'/v'.$number.'/'.Str::random(40);
        Storage::disk('local')->put($key, $content);

        $version = FileVersion::factory()->for($file)->create([
            'version_number' => $number,
            'storage_key' => $key,
            'original_name' => $file->name,
            'sha256' => hash('sha256', $content),
            'size_bytes' => strlen($content),
        ]);

        $file->latest_version_id = $version->id;
        $file->version_count = $file->versions()->count();
        $file->save();

        return $version;
    }

    private function fileWithVersions(User $user): File
    {
        $file = File::factory()->for($user)->create();
        $this->addVersion($file, 1, 'version one');
        $this->addVersion($file, 2, 'version two');

        return $file->refresh();
    }

    public function test_it_lists_versions_newest_first_and_flags_current(): void
    {
        $user = User::factory()->create();
        $file = $this->fileWithVersions($user);
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/files/{$file->public_id}/versions")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.version_number', 2)
            ->assertJsonPath('data.0.is_current', true)
            ->assertJsonPath('data.1.is_current', false)
            ->assertJsonMissingPath('data.0.storage_key');
    }

    public function test_it_downloads_a_specific_version(): void
    {
        $user = User::factory()->create();
        $file = $this->fileWithVersions($user);
        $first = $file->versions()->where('version_number', 1)->firstOrFail();
        Sanctum::actingAs($user);

        $response = $this->get("/api/v1/files/{$file->public_id}/versions/{$first->public_id}/download");
        $response->assertOk();
        $this->assertSame('version one', $response->streamedContent());
    }

    public function test_restoring_an_old_version_creates_a_new_current_version(): void
    {
        $user = User::factory()->create();
        $file = $this->fileWithVersions($user);
        $first = $file->versions()->where('version_number', 1)->firstOrFail();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/files/{$file->public_id}/versions/{$first->public_id}/restore")
            ->assertCreated()
            ->assertJsonPath('data.version_number', 3)
            ->assertJsonPath('data.is_current', true);

        $file->refresh();
        $this->assertSame(3, $file->version_count);
        // Restored content matches version 1, and older versions are preserved.
        $newest = $file->versions()->where('version_number', 3)->firstOrFail();
        $this->assertSame('version one', Storage::disk('local')->get($newest->storage_key));
        $this->assertSame(3, $file->versions()->count());
    }

    public function test_a_non_current_version_can_be_deleted(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $file = $this->fileWithVersions($user);
        $first = $file->versions()->where('version_number', 1)->firstOrFail();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/files/{$file->public_id}/versions/{$first->public_id}")
            ->assertAccepted();

        $this->assertDatabaseMissing('file_versions', ['id' => $first->id]);
        $this->assertSame(1, $file->fresh()->version_count);
        Queue::assertPushed(DeleteStoredFile::class, fn (DeleteStoredFile $job) => $job->storageKey === $first->storage_key);
    }

    public function test_the_current_version_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $file = $this->fileWithVersions($user);
        $current = $file->latestVersion;
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/files/{$file->public_id}/versions/{$current->public_id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'CONFLICT');

        $this->assertDatabaseHas('file_versions', ['id' => $current->id]);
    }

    public function test_a_user_cannot_access_another_users_versions(): void
    {
        $file = $this->fileWithVersions(User::factory()->create());
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/v1/files/{$file->public_id}/versions")->assertNotFound();
    }
}
