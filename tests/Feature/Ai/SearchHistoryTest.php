<?php

namespace Tests\Feature\Ai;

use App\Models\SearchQuery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SearchHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_the_users_history(): void
    {
        $user = User::factory()->create();
        SearchQuery::factory()->for($user)->count(3)->create();
        SearchQuery::factory()->create(); // another user

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/ai/search-history')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.pagination.total', 3)
            ->assertJsonStructure(['data' => [['id', 'query', 'filters', 'result_count', 'duration_ms', 'top_score', 'created_at']]]);
    }

    public function test_it_clears_all_history(): void
    {
        $user = User::factory()->create();
        SearchQuery::factory()->for($user)->count(3)->create();
        $other = SearchQuery::factory()->create();

        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/ai/search-history')->assertNoContent();

        $this->assertSame(0, $user->searchQueries()->count());
        $this->assertDatabaseHas('search_queries', ['id' => $other->id]);
    }

    public function test_it_deletes_a_single_search(): void
    {
        $user = User::factory()->create();
        $search = SearchQuery::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/ai/search-history/{$search->public_id}")->assertNoContent();
        $this->assertDatabaseMissing('search_queries', ['id' => $search->id]);
    }

    public function test_a_user_cannot_delete_another_users_search(): void
    {
        $search = SearchQuery::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson("/api/v1/ai/search-history/{$search->public_id}")->assertNotFound();
        $this->assertDatabaseHas('search_queries', ['id' => $search->id]);
    }

    public function test_history_requires_authentication(): void
    {
        $this->getJson('/api/v1/ai/search-history')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'AUTHENTICATION_REQUIRED');
    }
}
