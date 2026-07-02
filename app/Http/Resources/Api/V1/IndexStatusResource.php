<?php

namespace App\Http\Resources\Api\V1;

use App\Models\FileVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FileVersion
 *
 * The AI indexing state of a file's latest version, with a safe failure summary.
 */
class IndexStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $index = $this->contentIndex;

        return [
            'file_id' => $this->file?->public_id,
            'version_number' => $this->version_number,
            'ai_status' => $this->ai_status->value,
            'indexed_at' => $this->indexed_at?->toIso8601String(),
            'failure' => $this->ai_failure_code ? [
                'code' => $this->ai_failure_code,
                'message' => $this->ai_failure_message,
            ] : null,
            'description' => $index?->description,
            'keywords' => $index?->keywords,
            'language' => $index?->language,
        ];
    }
}
