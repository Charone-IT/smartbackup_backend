<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Insights\InsightsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function __construct(private readonly InsightsService $insights) {}

    public function __invoke(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'recommendations' => $this->insights->recommendations($request->user()),
        ]);
    }
}
