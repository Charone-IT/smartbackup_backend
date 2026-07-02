<?php

namespace Database\Factories;

use App\Models\FileContentChunk;
use App\Models\FileContentIndex;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FileContentChunk>
 */
class FileContentChunkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'file_content_index_id' => FileContentIndex::factory(),
            'sequence' => 0,
            'snippet' => fake()->paragraph(),
            'embedding' => array_map(fn () => fake()->randomFloat(6, -1, 1), range(1, 8)),
            'embedding_model' => 'fake-embedding',
        ];
    }
}
