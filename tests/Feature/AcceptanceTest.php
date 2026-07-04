<?php

namespace Tests\Feature;

use App\Models\FileContentIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The end-to-end acceptance scenario from roadmap §18, proving the full flow
 * with the deterministic fake AI provider. This is the release gate before
 * Flutter integration.
 */
class AcceptanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Authenticate as the given token. Guards are forgotten first so each call
     * re-resolves the bearer token, matching real per-request behavior (the app
     * instance is otherwise shared across requests within one test).
     */
    private function actingWith(string $token): self
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($token);

        return $this;
    }

    private function register(string $email): string
    {
        return $this->postJson('/api/v1/auth/register', [
            'name' => 'User '.$email,
            'email' => $email,
            'password' => 'Str0ngPass1',
            'password_confirmation' => 'Str0ngPass1',
            'device_name' => 'Test device',
            'ai_indexing_consent' => true,
        ])->assertCreated()->json('data.token');
    }

    /**
     * @return array<string, mixed>
     */
    private function upload(string $token, string $sessionId, string $content, string $clientFileId): array
    {
        return $this->actingWith($token)->post("/api/v1/backup-sessions/{$sessionId}/files", [
            'file' => UploadedFile::fake()->createWithContent('report.txt', $content),
            'client_file_id' => $clientFileId,
            'client_upload_id' => (string) Str::uuid(),
            'relative_path' => '/Documents/report.txt',
            'sha256' => hash('sha256', $content),
        ], ['Accept' => 'application/json'])->json();
    }

    private function search(string $token, string $query): TestResponse
    {
        return $this->actingWith($token)->postJson('/api/v1/ai/search', ['query' => $query]);
    }

    public function test_full_backup_and_search_lifecycle(): void
    {
        Storage::fake('local');

        // 1. Register User A and User B.
        $tokenA = $this->register('alex@example.com');
        $tokenB = $this->register('blake@example.com');

        // 2. A creates a policy and a backup session.
        $this->actingWith($tokenA)->putJson('/api/v1/backup-policy', ['frequency' => 'daily'])->assertOk();
        $sessionId = $this->actingWith($tokenA)->postJson('/api/v1/backup-sessions', [
            'client_session_id' => (string) Str::uuid(),
        ])->assertCreated()->json('data.id');

        // 3-4. A uploads a small file; the API accepts it with ai_status queued.
        $upload = $this->upload($tokenA, $sessionId, 'The 2025 marketing budget funds advertising and events.', 'device-file-1');
        $fileId = $upload['data']['file']['id'];
        $this->assertSame('queued', $upload['data']['version']['ai_status']);

        // 5-6. The worker (sync) indexes it; index-status exposes the metadata.
        $this->actingWith($tokenA)->getJson("/api/v1/files/{$fileId}/index-status")
            ->assertOk()
            ->assertJsonPath('data.ai_status', 'indexed')
            ->assertJsonStructure(['data' => ['description', 'keywords']]);

        // 7. A natural-language query returns the file with a match percentage.
        $results = $this->search($tokenA, 'marketing advertising budget')->assertOk()->json('data.results');
        $this->assertSame($fileId, $results[0]['file']['id']);
        $this->assertGreaterThan(0, $results[0]['match_percentage']);

        // 8. An unrelated query does not return it above the threshold.
        $this->search($tokenA, 'submarine volcano astronomy')->assertOk()->assertJsonPath('meta.result_count', 0);

        // 9. User B cannot see, search, or download the file.
        $this->actingWith($tokenB)->getJson("/api/v1/files/{$fileId}")->assertNotFound();
        $this->actingWith($tokenB)->getJson("/api/v1/files/{$fileId}/download")->assertNotFound();
        $this->search($tokenB, 'marketing advertising budget')->assertOk()->assertJsonPath('meta.result_count', 0);

        // 10-11. A uploads changed content as version 2; search uses it as current.
        $upload2 = $this->upload($tokenA, $sessionId, 'Updated quarterly sales figures for the northern region.', 'device-file-1');
        $this->assertSame(2, $upload2['data']['version']['version_number']);
        $this->search($tokenA, 'quarterly sales northern region')->assertOk()
            ->assertJsonPath('data.results.0.file.id', $fileId);

        // 12. Restoring version 1 creates version 3 (audit trail preserved).
        $versions = $this->actingWith($tokenA)->getJson("/api/v1/files/{$fileId}/versions")->assertOk()->json('data');
        $version1 = collect($versions)->firstWhere('version_number', 1);
        $this->actingWith($tokenA)->postJson("/api/v1/files/{$fileId}/versions/{$version1['id']}/restore")
            ->assertCreated()->assertJsonPath('data.version_number', 3);

        // 13. Trash removes the file from lists and AI search.
        $this->actingWith($tokenA)->deleteJson("/api/v1/files/{$fileId}")->assertNoContent();
        $this->actingWith($tokenA)->getJson('/api/v1/files')->assertJsonCount(0, 'data');
        $this->search($tokenA, 'marketing advertising budget')->assertOk()->assertJsonPath('meta.result_count', 0);

        // 14. Restore returns it to lists and search (v3 carries v1's copied index).
        $this->actingWith($tokenA)->postJson("/api/v1/files/{$fileId}/restore")->assertOk();
        $this->actingWith($tokenA)->getJson('/api/v1/files')->assertJsonCount(1, 'data');
        $this->search($tokenA, 'marketing advertising budget')->assertOk()
            ->assertJsonPath('data.results.0.file.id', $fileId);

        // 15. Purge deletes vectors, metadata, and all stored objects.
        $this->actingWith($tokenA)->deleteJson("/api/v1/files/{$fileId}/purge")->assertAccepted();
        $this->assertDatabaseMissing('files', ['public_id' => $fileId]);
        $this->assertSame(0, FileContentIndex::count());
        $this->assertEmpty(Storage::disk('local')->allFiles('backups'));

        // 16. Logout revokes the current token.
        $this->actingWith($tokenA)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->actingWith($tokenA)->getJson('/api/v1/me')->assertUnauthorized();
    }
}
