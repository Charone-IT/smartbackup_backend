<?php

namespace Tests\Feature\Ai;

use App\Enums\AiIndexingStatus;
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

/**
 * Ranking evaluation against the non-sensitive fixture corpus. Uses the
 * deterministic fake providers, so it asserts ordering, not live scores.
 */
class SearchEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private const MIME_TYPES = [
        'txt' => 'text/plain',
        'md' => 'text/markdown',
        'csv' => 'text/csv',
        'json' => 'application/json',
    ];

    private function indexCorpus(User $user): void
    {
        foreach (glob(base_path('tests/Fixtures/ai-evaluation/documents/*')) as $path) {
            $name = basename($path);
            $mime = self::MIME_TYPES[pathinfo($name, PATHINFO_EXTENSION)] ?? 'text/plain';
            $content = (string) file_get_contents($path);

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
        }
    }

    public function test_expected_documents_rank_above_unrelated_ones(): void
    {
        Storage::fake('local');
        $user = User::factory()->withAiConsent()->create();
        $this->indexCorpus($user);
        Sanctum::actingAs($user);

        // [query => [expected file, a clearly unrelated file]]. Ranking is
        // asserted (expected above unrelated) rather than an exact score,
        // because the fixtures use the deterministic fake embeddings.
        $expectations = [
            'Find the instructions for restoring the database and queue workers.' => ['disaster-recovery.md', 'employee-handbook.txt'],
            'How many vacation days can carry over to next year?' => ['employee-handbook.txt', 'disaster-recovery.md'],
            'Find the itinerary that includes a visit to Lobe Falls.' => ['travel-itinerary.json', 'marketing-budget-2025.txt'],
            'How much money is assigned to advertising and events?' => ['marketing-budget-2025.txt', 'employee-handbook.txt'],
        ];

        foreach ($expectations as $query => [$expectedFile, $unrelatedFile]) {
            $results = $this->postJson('/api/v1/ai/search', [
                'query' => $query,
                'minimum_match_percentage' => 0,
            ])->assertOk()->json('data.results');

            $ranks = array_flip(array_column(array_column($results, 'file'), 'name'));

            $this->assertArrayHasKey($expectedFile, $ranks, "Missing '{$expectedFile}' for: {$query}");
            $this->assertLessThan(
                $ranks[$unrelatedFile] ?? PHP_INT_MAX,
                $ranks[$expectedFile],
                "Expected '{$expectedFile}' to rank above '{$unrelatedFile}' for: {$query}",
            );
        }
    }
}
