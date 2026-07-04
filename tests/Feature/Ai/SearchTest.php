<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\EmbeddingProvider;
use App\Enums\AiIndexingStatus;
use App\Exceptions\Ai\TransientIndexingException;
use App\Jobs\IndexFileVersion;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\User;
use App\Services\Files\FileIndexingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function indexedFile(User $user, string $content, string $name = 'doc.txt', string $mime = 'text/plain'): File
    {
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
            'ai_status' => AiIndexingStatus::Queued,
        ]);

        $file->latest_version_id = $version->id;
        $file->version_count = 1;
        $file->save();

        (new IndexFileVersion($version->id))->handle(app(FileIndexingService::class));

        return $file->refresh();
    }

    public function test_search_returns_the_matching_file_with_relevance_details(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $this->indexedFile($user, 'The 2025 marketing budget allocates funds to advertising and events.', 'marketing.txt');
        $this->indexedFile($user, 'Disaster recovery runbook for restoring the database and queue workers.', 'recovery.md', 'text/markdown');
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/ai/search', ['query' => 'advertising and events budget']);

        $response
            ->assertOk()
            ->assertJsonPath('data.query', 'advertising and events budget')
            ->assertJsonPath('meta.score_notice', 'Match percentage is a relevance score, not a probability.')
            ->assertJsonStructure([
                'data' => ['query', 'results' => [[
                    'file' => ['id', 'name', 'relative_path', 'mime_type', 'size_bytes', 'version'],
                    'match_percentage', 'match_type', 'description', 'matched_snippet', 'matched_keywords', 'download_url',
                ]]],
                'meta' => ['result_count', 'duration_ms'],
            ]);

        $this->assertSame('marketing.txt', $response->json('data.results.0.file.name'));
        $this->assertGreaterThan(0, $response->json('data.results.0.match_percentage'));
    }

    public function test_results_are_ordered_by_relevance(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $this->indexedFile($user, 'The 2025 marketing budget allocates funds to advertising and events.', 'marketing.txt');
        $this->indexedFile($user, 'Employee handbook covering vacation days, sick leave, and remote work.', 'handbook.txt');
        Sanctum::actingAs($user);

        $results = $this->postJson('/api/v1/ai/search', ['query' => 'marketing advertising budget'])
            ->assertOk()->json('data.results');

        $this->assertSame('marketing.txt', $results[0]['file']['name']);
        $percentages = array_column($results, 'match_percentage');
        $sorted = $percentages;
        rsort($sorted);
        $this->assertSame($sorted, $percentages);
    }

    public function test_minimum_match_percentage_filters_results(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $this->indexedFile($user, 'The 2025 marketing budget allocates funds to advertising and events.', 'marketing.txt');
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ai/search', [
            'query' => 'marketing budget',
            'minimum_match_percentage' => 100,
        ])
            ->assertOk()
            ->assertJsonPath('meta.result_count', 0);
    }

    public function test_trashed_files_are_excluded(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $file = $this->indexedFile($user, 'The 2025 marketing budget allocates funds to advertising.', 'marketing.txt');
        $file->delete();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ai/search', ['query' => 'marketing budget advertising'])
            ->assertOk()
            ->assertJsonPath('meta.result_count', 0);
    }

    public function test_only_the_latest_version_is_searched(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $file = $this->indexedFile($user, 'The 2025 marketing budget allocates funds to advertising.', 'marketing.txt');

        // A newer, unindexed version becomes current.
        $key = 'backups/'.$user->public_id.'/'.$file->public_id.'/v2/'.Str::random(40);
        Storage::disk('local')->put($key, 'unrelated new content');
        $v2 = FileVersion::factory()->for($file)->create([
            'version_number' => 2,
            'storage_key' => $key,
            'ai_status' => AiIndexingStatus::NotRequested,
        ]);
        $file->latest_version_id = $v2->id;
        $file->version_count = 2;
        $file->save();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ai/search', ['query' => 'marketing budget advertising'])
            ->assertOk()
            ->assertJsonPath('meta.result_count', 0);
    }

    public function test_a_user_never_sees_another_users_files(): void
    {
        $owner = User::factory()->withAiConsent()->create();
        $this->indexedFile($owner, 'The 2025 marketing budget allocates funds to advertising and events.', 'marketing.txt');

        Sanctum::actingAs(User::factory()->withAiConsent()->create());

        $this->postJson('/api/v1/ai/search', ['query' => 'marketing budget advertising'])
            ->assertOk()
            ->assertJsonPath('meta.result_count', 0);
    }

    public function test_search_is_recorded_in_history(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $this->indexedFile($user, 'The 2025 marketing budget allocates funds to advertising and events.', 'marketing.txt');
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ai/search', ['query' => 'marketing budget'])->assertOk();

        $this->assertDatabaseHas('search_queries', [
            'user_id' => $user->id,
            'query' => 'marketing budget',
            'result_count' => 1,
        ]);
    }

    public function test_provider_outage_returns_a_generic_error(): void
    {
        $user = User::factory()->withAiConsent()->create();
        $this->indexedFile($user, 'The 2025 marketing budget allocates funds to advertising.', 'marketing.txt');
        Sanctum::actingAs($user);

        // Swap the embedding provider only for the search request.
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

        $this->postJson('/api/v1/ai/search', ['query' => 'marketing budget'])
            ->assertStatus(503)
            ->assertJsonPath('code', 'AI_UNAVAILABLE');
    }

    public function test_query_is_required(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/ai/search', ['query' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['query']);
    }

    public function test_search_requires_authentication(): void
    {
        $this->postJson('/api/v1/ai/search', ['query' => 'anything'])
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }

    public function test_search_is_rate_limited_per_user(): void
    {
        Sanctum::actingAs(User::factory()->withAiConsent()->create());

        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/v1/ai/search', ['query' => 'anything'])->assertOk();
        }

        $this->postJson('/api/v1/ai/search', ['query' => 'anything'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'RATE_LIMITED');
    }
}
