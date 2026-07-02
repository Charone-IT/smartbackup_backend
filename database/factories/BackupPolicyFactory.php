<?php

namespace Database\Factories;

use App\Models\BackupPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BackupPolicy>
 */
class BackupPolicyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'frequency' => 'realtime',
            'network' => 'wifi',
            'minimum_battery_percent' => 30,
            'destination' => 'cloud',
            'maximum_file_bytes' => 524_288_000,
            'included_types' => ['document', 'image', 'video'],
            'excluded_paths' => ['/Android/data/cache'],
            'ai_indexing_enabled' => true,
        ];
    }
}
