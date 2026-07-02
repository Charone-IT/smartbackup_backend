<?php

namespace App\Http\Resources\Api\V1;

use App\Models\BackupPolicy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BackupPolicy
 */
class BackupPolicyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'frequency' => $this->frequency?->value,
            'network' => $this->network?->value,
            'minimum_battery_percent' => $this->minimum_battery_percent,
            'destination' => $this->destination?->value,
            'maximum_file_bytes' => $this->maximum_file_bytes,
            'included_types' => $this->included_types,
            'excluded_paths' => $this->excluded_paths,
            'ai_indexing_enabled' => (bool) $this->ai_indexing_enabled,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
