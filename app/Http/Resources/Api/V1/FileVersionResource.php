<?php

namespace App\Http\Resources\Api\V1;

use App\Models\FileVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FileVersion
 *
 * The physical `disk` and `storage_key` are intentionally never serialized.
 */
class FileVersionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $filePublicId = $this->file?->public_id;

        return [
            'id' => $this->public_id,
            'version_number' => $this->version_number,
            'original_name' => $this->original_name,
            'mime_type' => $this->server_mime_type,
            'size_bytes' => $this->size_bytes,
            'sha256' => $this->sha256,
            'source_modified_at' => $this->source_modified_at?->toIso8601String(),
            'ai_status' => $this->ai_status->value,
            'ai_failure_code' => $this->ai_failure_code,
            'indexed_at' => $this->indexed_at?->toIso8601String(),
            'is_current' => $this->isCurrent(),
            'download_url' => $filePublicId
                ? '/api/v1/files/'.$filePublicId.'/versions/'.$this->public_id.'/download'
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
