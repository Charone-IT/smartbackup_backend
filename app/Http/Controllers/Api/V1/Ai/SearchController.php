<?php

namespace App\Http\Controllers\Api\V1\Ai;

use App\DTOs\SearchParameters;
use App\Enums\ApiErrorCode;
use App\Exceptions\Ai\TransientIndexingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Ai\SearchRequest;
use App\Services\Search\FileSearchService;
use App\Support\ApiResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SearchController extends Controller
{
    public function __construct(private readonly FileSearchService $search) {}

    /**
     * Semantic/hybrid search over the user's latest indexed versions.
     */
    public function search(SearchRequest $request): JsonResponse
    {
        $user = $request->user();
        $params = SearchParameters::fromValidated($request->validated());

        $startedAt = hrtime(true);

        try {
            $outcome = $this->search->search($user, $params);
        } catch (TransientIndexingException|ConnectionException $e) {
            // Never leak provider details; fail generically.
            return ApiResponse::error(
                'Search is temporarily unavailable. Please try again shortly.',
                ApiErrorCode::AiUnavailable,
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        $user->searchQueries()->create([
            'query' => $params->query,
            'filters' => $params->filtersForStorage(),
            'result_count' => count($outcome['results']),
            'duration_ms' => $durationMs,
            'top_score' => $outcome['top_score'],
        ]);

        return ApiResponse::success([
            'query' => $params->query,
            'results' => $outcome['results'],
        ], meta: [
            'result_count' => count($outcome['results']),
            'duration_ms' => $durationMs,
            'score_notice' => 'Match percentage is a relevance score, not a probability.',
        ]);
    }
}
