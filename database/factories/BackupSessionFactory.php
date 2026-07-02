<?php

namespace Database\Factories;

use App\Enums\BackupSessionStatus;
use App\Models\BackupSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BackupSession>
 */
class BackupSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'client_session_id' => (string) Str::uuid(),
            'status' => BackupSessionStatus::Open,
            'started_at' => now(),
            'files_discovered' => 0,
            'files_uploaded' => 0,
            'files_failed' => 0,
            'bytes_uploaded' => 0,
        ];
    }

    public function status(BackupSessionStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
