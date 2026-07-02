<?php

namespace App\Http\Resources\Api\V1;

use App\Models\BackupSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BackupSession
 */
class BackupSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'client_session_id' => $this->client_session_id,
            'status' => $this->status->value,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'files_discovered' => $this->files_discovered,
            'files_uploaded' => $this->files_uploaded,
            'files_failed' => $this->files_failed,
            'bytes_uploaded' => $this->bytes_uploaded,
            'completion_percentage' => $this->completionPercentage(),
            'error_summary' => $this->error_summary,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
