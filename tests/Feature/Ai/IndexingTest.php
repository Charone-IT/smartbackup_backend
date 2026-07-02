<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\EmbeddingProvider;
use App\Enums\AiIndexingStatus;
use App\Exceptions\Ai\TransientIndexingException;
use App\Jobs\IndexFileVersion;
use App\Models\File;
use App\Models\FileContentChunk;
use App\Models\FileContentIndex;
use App\Models\FileVersion;
use App\Models\User;
use App\Services\Files\FileIndexingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IndexingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function storedVersion(
        User $user,
        string $content = 'The 2025 marketing budget covers campaign spend and channel allocation across the year.',
        string $name = 'notes.txt',
        string $mime = 'text/plain',
        AiIndexingStatus $status = AiIndexingStatus::Queued,
    ): FileVersion {
        $file = File::factory()->for($user)->create([
            'name' => $name,
            'relative_path' => '/Documents/'.$name,
            'mime_type' => $mime,
            'category' => 'document',
        ]);

        $key = 'backups/'.$user->public_id.'/'.$file->public_id.'/v1/'.Str::random(40);
        Storage::disk('local')->put($key, $content);

        $version = FileVersion::factory()->for($file)->create([
            'version_number' => 1,
            'storage_key' => $key,
            'server_mime_type' => $mime,
            'original_name' => $name,
            'sha256' => hash('sha256', $content),
            'size_bytes' => strlen($content),
            'ai_status' => $status,
        ]);

        $file->latest_version_id = $version->id;
        $file->version_count = 1;
        $file->save();

        return $version->fresh();
    }

    private function runIndexing(FileVersion $version): void
    {
        (new IndexFileVersion($version->id))->handle(app(FileIndexingService::class));
    }

    public function test_a_supported_version_is_indexed(): void
    {
        $version = $this->storedVersion(User::factory()->withAiConsent()->create());

        $this->runIndexing($version);

        $version->refresh();
        $this->assertSame(AiIndexingStatus::Indexed, $version->ai_status);
        $this->assertNotNull($version->indexed_at);

        $index = $version->contentIndex;
        $this->assertNotNull($index);
        $this->assertNotEmpty($index->description);
        $this->assertIsArray($index->keywords);
        $this->assertCount((int) config('smartbackup.ai.embedding_dimensions'), $index->embedding);
        $this->assertSame('fake-embedding-v1', $index->embedding_model);
        $this->assertSame('fake-description-v1', $index->description_model);
        $this->assertSame(hash('sha256', 'The 2025 marketing budget covers campaign spend and channel allocation across the year.'), $index->content_hash);
        $this->assertGreaterThanOrEqual(1, $index->chunks()->count());
    }

    public function test_empty_content_is_marked_failed_without_retry(): void
    {
        $version = $this->storedVersion(User::factory()->withAiConsent()->create(), content: '');

        $this->runIndexing($version);

        $version->refresh();
        $this->assertSame(AiIndexingStatus::Failed, $version->ai_status);
        $this->assertSame('empty_content', $version->ai_failure_code);
        $this->assertNull($version->contentIndex);
    }

    public function test_revoked_consent_skips_indexing(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $version = $this->storedVersion($user);

        $user->revokeAiConsent();
        $this->runIndexing($version);

        $version->refresh();
        $this->assertSame(AiIndexingStatus::NotConsented, $version->ai_status);
        $this->assertNull($version->contentIndex);
    }

    public function test_indexing_is_idempotent(): void
    {
        $version = $this->storedVersion(User::factory()->withAiConsent()->create());

        $this->runIndexing($version);
        $chunkCount = FileContentChunk::count();

        $this->runIndexing($version->fresh());

        $this->assertSame(1, FileContentIndex::count());
        $this->assertSame($chunkCount, FileContentChunk::count());
    }

    public function test_index_status_endpoint_returns_metadata(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $version = $this->storedVersion($user);
        $this->runIndexing($version);
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/files/{$version->file->public_id}/index-status")
            ->assertOk()
            ->assertJsonPath('data.ai_status', 'indexed')
            ->assertJsonPath('data.version_number', 1)
            ->assertJsonStructure(['data' => ['description', 'keywords', 'language', 'indexed_at']]);
    }

    public function test_reindex_rebuilds_a_removed_index(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $version = $this->storedVersion($user);
        $this->runIndexing($version);
        Sanctum::actingAs($user);

        // Remove the index, then rebuild it via reindex (runs synchronously).
        $this->deleteJson("/api/v1/files/{$version->file->public_id}/index")->assertAccepted();
        $this->assertSame(0, FileContentIndex::count());

        $this->postJson("/api/v1/files/{$version->file->public_id}/reindex")->assertAccepted();

        $this->assertSame(1, FileContentIndex::count());
        $this->assertSame(AiIndexingStatus::Indexed, $version->fresh()->ai_status);
    }

    public function test_reindex_respects_revoked_consent(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $version = $this->storedVersion($user);
        $this->runIndexing($version);

        $user->revokeAiConsent();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/files/{$version->file->public_id}/reindex")
            ->assertAccepted()
            ->assertJsonPath('data.ai_status', 'not_consented');
    }

    public function test_delete_index_removes_vectors_but_keeps_the_backup(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $version = $this->storedVersion($user);
        $this->runIndexing($version);
        $key = $version->storage_key;
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/files/{$version->file->public_id}/index")->assertAccepted();

        $this->assertSame(0, FileContentIndex::count());
        $this->assertSame(0, FileContentChunk::count());
        $this->assertSame(AiIndexingStatus::NotRequested, $version->fresh()->ai_status);
        Storage::disk('local')->assertExists($key);
        $this->assertDatabaseHas('file_versions', ['id' => $version->id]);
    }

    public function test_transient_provider_error_propagates_for_retry(): void
    {
        $this->app->bind(EmbeddingProvider::class, fn () => new class implements EmbeddingProvider
        {
            public function model(): string
            {
                return 'down';
            }

            public function dimensions(): int
            {
                return 8;
            }

            public function embed(array $texts): array
            {
                throw new TransientIndexingException('embedding_provider_error', 'provider down');
            }
        });

        $version = $this->storedVersion(User::factory()->withAiConsent()->create());

        $this->expectException(TransientIndexingException::class);
        (new IndexFileVersion($version->id))->handle(app(FileIndexingService::class));
    }

    public function test_failed_hook_marks_the_version_failed(): void
    {
        $version = $this->storedVersion(User::factory()->withAiConsent()->create());

        (new IndexFileVersion($version->id))->failed(
            new TransientIndexingException('embedding_provider_error', 'gave up'),
        );

        $this->assertSame(AiIndexingStatus::Failed, $version->fresh()->ai_status);
        $this->assertSame('embedding_provider_error', $version->fresh()->ai_failure_code);
    }

    public function test_index_status_is_owner_scoped(): void
    {
        $version = $this->storedVersion(User::factory()->withAiConsent()->create());
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/v1/files/{$version->file->public_id}/index-status")->assertNotFound();
    }
}
