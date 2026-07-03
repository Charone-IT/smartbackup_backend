<?php

namespace App\Http\Controllers\Api\V1\Ai;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SearchQueryResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SearchHistoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->input('page.size', 20)));
        $page = max(1, (int) $request->input('page.number', 1));

        $history = $request->user()->searchQueries()->latest()
            ->paginate($perPage, ['*'], 'page[number]', $page);

        return ApiResponse::success(
            SearchQueryResource::collection($history->items()),
            meta: ['pagination' => [
                'total' => $history->total(),
                'per_page' => $history->perPage(),
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
            ]],
        );
    }

    /**
     * Clear all of the current user's search history.
     */
    public function clear(Request $request): Response
    {
        $request->user()->searchQueries()->delete();

        return response()->noContent();
    }

    public function destroy(Request $request, string $search): Response
    {
        $request->user()->searchQueries()->where('public_id', $search)->firstOrFail()->delete();

        return response()->noContent();
    }
}
