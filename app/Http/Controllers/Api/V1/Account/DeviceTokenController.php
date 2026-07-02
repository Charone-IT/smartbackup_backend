<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DeviceTokenResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeviceTokenController extends Controller
{
    /**
     * List the current user's active device tokens (never the token values).
     */
    public function index(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()->latest()->get();

        return ApiResponse::success(DeviceTokenResource::collection($tokens));
    }

    /**
     * Revoke one of the current user's device tokens.
     */
    public function destroy(Request $request, string $tokenId): Response
    {
        // Scoping the query to the user's own tokens makes it impossible to
        // revoke another user's device, returning 404 rather than 403.
        $token = $request->user()->tokens()->whereKey($tokenId)->firstOrFail();

        $token->delete();

        return response()->noContent();
    }
}
