<?php

namespace App\Http\Controllers\Api\V1\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Account\DeleteAccountRequest;
use App\Http\Requests\Api\V1\Account\UpdatePasswordRequest;
use App\Http\Requests\Api\V1\Account\UpdateProfileRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Jobs\DeleteAccount;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    /**
     * The current account and its preferences.
     */
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    /**
     * Update the name and allowed preferences.
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($request->has('name')) {
            $user->name = $request->validated('name');
            $user->save();
        }

        if ($request->has('ai_indexing_consent')) {
            $request->boolean('ai_indexing_consent')
                ? $user->grantAiConsent()
                : $user->revokeAiConsent();
        }

        return ApiResponse::success(new UserResource($user->refresh()));
    }

    /**
     * Change the password after confirming the current password.
     */
    public function updatePassword(UpdatePasswordRequest $request): Response
    {
        $user = $request->user();

        $user->update([
            'password' => $request->validated('password'),
        ]);

        // Keep the current device signed in; revoke every other token.
        $current = $user->currentAccessToken();
        $query = $user->tokens();

        if ($current instanceof PersonalAccessToken) {
            $query->whereKeyNot($current->getKey());
        }

        $query->delete();

        return response()->noContent();
    }

    /**
     * Queue deletion of the account and all of its data.
     */
    public function destroy(DeleteAccountRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->revokeAllTokens();
        DeleteAccount::dispatch($user->id);

        return ApiResponse::success([
            'message' => 'Account deletion has been scheduled.',
        ], status: Response::HTTP_ACCEPTED);
    }
}
