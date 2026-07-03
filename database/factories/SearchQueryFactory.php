<?php

namespace Database\Factories;

use App\Models\SearchQuery;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SearchQuery>
 */
class SearchQueryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'query' => fake()->sentence(),
            'filters' => [],
            'result_count' => fake()->numberBetween(0, 10),
            'duration_ms' => fake()->numberBetween(20, 500),
            'top_score' => fake()->randomFloat(5, 0, 1),
        ];
    }
}
