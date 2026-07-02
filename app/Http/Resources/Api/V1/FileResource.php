<?php

namespace App\Http\Resources\Api\V1;

use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin File
 */
class FileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'relative_path' => $this->relative_path,
            'extension' => $this->extension,
            'mime_type' => $this->mime_type,
            'category' => $this->category?->value,
            'version_count' => $this->version_count,
            'latest_version' => $this->whenLoaded('latestVersion', fn (): ?array => $this->latestVersion ? [
                'id' => $this->latestVersion->public_id,
                'version_number' => $this->latestVersion->version_number,
                'size_bytes' => $this->latestVersion->size_bytes,
                'ai_status' => $this->latestVersion->ai_status->value,
            ] : null),
            'trashed' => $this->trashed(),
            'download_url' => '/api/v1/files/'.$this->public_id.'/download',
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
