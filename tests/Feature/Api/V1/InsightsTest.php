<?php

namespace Tests\Feature\Api\V1;

use App\Enums\AiIndexingStatus;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InsightsTest extends TestCase
{
    use RefreshDatabase;

    private function fileWith(
        User $user,
        AiIndexingStatus $status,
        string $category = 'document',
        int $size = 1_000,
        ?string $sha = null,
    ): File {
        $file = File::factory()->for($user)->create(['category' => $category]);
        $version = FileVersion::factory()->for($file)->create([
            'version_number' => 1,
            'ai_status' => $status,
            'size_bytes' => $size,
            'sha256' => $sha ?? hash('sha256', Str::random()),
        ]);
        $file->latest_version_id = $version->id;
        $file->version_count = 1;
        $file->save();

        return $file;
    }

    public function test_dashboard_reports_real_counts(): void
    {
        $user = User::factory()->create();
        $this->fileWith($user, AiIndexingStatus::Indexed, size: 100);
        $this->fileWith($user, AiIndexingStatus::Indexed, size: 200);
        $this->fileWith($user, AiIndexingStatus::Queued, size: 50);
        $this->fileWith($user, AiIndexingStatus::Failed, size: 50);
        $this->fileWith($user, AiIndexingStatus::NotRequested, size: 100);
        $this->fileWith(User::factory()->create(), AiIndexingStatus::Indexed); // other user

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.files.total', 5)
            ->assertJsonPath('data.files.protected', 2)
            ->assertJsonPath('data.files.pending', 1)
            ->assertJsonPath('data.files.failed', 1)
            ->assertJsonPath('data.files.not_indexed', 1)
            ->assertJsonPath('data.storage.bytes', 500)
            ->assertJsonPath('data.health_score', 40)
            ->assertJsonStructure(['data' => ['recent_activity']]);
    }

    public function test_storage_breaks_down_by_category_and_destination(): void
    {
        $user = User::factory()->create();
        $this->fileWith($user, AiIndexingStatus::Indexed, 'document', 100);
        $this->fileWith($user, AiIndexingStatus::Indexed, 'document', 200);
        $this->fileWith($user, AiIndexingStatus::SkippedType, 'image', 300);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/storage')
            ->assertOk()
            ->assertJsonPath('data.total.files', 3)
            ->assertJsonPath('data.total.bytes', 600)
            ->assertJsonPath('data.by_destination.0.destination', 'cloud')
            ->assertJsonPath('data.by_destination.0.bytes', 600);

        $categories = collect($response->json('data.by_category'))->keyBy('category');
        $this->assertSame(2, $categories['document']['files']);
        $this->assertSame(300, $categories['document']['bytes']);
        $this->assertSame(1, $categories['image']['files']);
    }

    public function test_recommendations_are_rule_based(): void
    {
        $user = User::factory()->create();
        $this->fileWith($user, AiIndexingStatus::NotRequested, 'document');   // unindexed document
        $this->fileWith($user, AiIndexingStatus::Failed, 'document');         // failed indexing
        $this->fileWith($user, AiIndexingStatus::Indexed, 'document', sha: 'DUPLICATEHASH');
        $this->fileWith($user, AiIndexingStatus::Indexed, 'document', sha: 'DUPLICATEHASH');

        Sanctum::actingAs($user);

        $recommendations = collect(
            $this->getJson('/api/v1/recommendations')->assertOk()->json('data.recommendations')
        )->keyBy('type');

        $this->assertSame(1, $recommendations['unindexed_documents']['count']);
        $this->assertSame(1, $recommendations['failed_indexing']['count']);
        $this->assertSame(1, $recommendations['duplicate_files']['count']);
    }

    public function test_recommendations_are_empty_when_nothing_is_actionable(): void
    {
        $user = User::factory()->create();
        $this->fileWith($user, AiIndexingStatus::Indexed);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/recommendations')
            ->assertOk()
            ->assertJsonPath('data.recommendations', []);
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/v1/dashboard')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }
}
