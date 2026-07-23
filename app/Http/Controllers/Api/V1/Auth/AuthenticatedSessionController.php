<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\ApiErrorCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Validate credentials and issue a device token.
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            return ApiResponse::error(
                'The provided credentials are incorrect.',
                ApiErrorCode::InvalidCredentials,
                Response::HTTP_UNAUTHORIZED,
            );
        }

        if (! $user->is_active) {
            return ApiResponse::error(
                'This account has been suspended. Contact support for assistance.',
                ApiErrorCode::Forbidden,
                Response::HTTP_FORBIDDEN,
            );
        }

        $token = $user->createToken($request->validated('device_name'))->plainTextToken;

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Revoke the token used for the current request.
     */
    public function destroy(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }

    /**
     * Revoke every token belonging to the current user.
     */
    public function destroyAll(Request $request): Response
    {
        $request->user()->revokeAllTokens();

        return response()->noContent();
    }
}
