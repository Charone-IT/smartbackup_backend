<?php

namespace Database\Factories;

use App\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->word().'.pdf';

        return [
            'public_id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'client_file_id' => (string) Str::uuid(),
            'name' => $name,
            'relative_path' => '/Documents/'.$name,
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'category' => 'document',
            'version_count' => 0,
        ];
    }
}
