<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SearchQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SearchQuery
 */
class SearchQueryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'query' => $this->query,
            'filters' => $this->filters,
            'result_count' => $this->result_count,
            'duration_ms' => $this->duration_ms,
            'top_score' => $this->top_score,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
