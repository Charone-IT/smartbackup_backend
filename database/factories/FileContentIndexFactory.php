<?php

namespace Database\Factories;

use App\Models\FileContentIndex;
use App\Models\FileVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FileContentIndex>
 */
class FileContentIndexFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'file_version_id' => FileVersion::factory(),
            'description' => fake()->sentence(12),
            'keywords' => fake()->words(4),
            'language' => 'en',
            'embedding' => array_map(fn () => fake()->randomFloat(6, -1, 1), range(1, 8)),
            'description_model' => 'fake-description',
            'embedding_model' => 'fake-embedding',
            'content_hash' => hash('sha256', fake()->unique()->uuid()),
            'provider_request_id' => null,
            'input_tokens' => null,
            'indexed_at' => now(),
        ];
    }
}
