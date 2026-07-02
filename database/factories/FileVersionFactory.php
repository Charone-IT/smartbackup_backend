<?php

namespace Database\Factories;

use App\Enums\AiIndexingStatus;
use App\Models\File;
use App\Models\FileVersion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FileVersion>
 */
class FileVersionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $publicId = (string) Str::uuid();

        return [
            'public_id' => $publicId,
            'file_id' => File::factory(),
            'backup_session_id' => null,
            'client_upload_id' => (string) Str::uuid(),
            'version_number' => 1,
            'disk' => 'local',
            'storage_key' => 'backups/'.Str::uuid().'/'.$publicId.'/v1/'.Str::random(40),
            'original_name' => 'document.pdf',
            'server_mime_type' => 'application/pdf',
            'size_bytes' => 2_516_582,
            'sha256' => hash('sha256', $publicId),
            'ai_status' => AiIndexingStatus::NotRequested,
        ];
    }

    public function aiStatus(AiIndexingStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['ai_status' => $status]);
    }
}
