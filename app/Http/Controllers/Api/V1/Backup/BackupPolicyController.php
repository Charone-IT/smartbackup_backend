<?php

namespace App\Http\Controllers\Api\V1\Backup;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Backup\UpdateBackupPolicyRequest;
use App\Http\Resources\Api\V1\BackupPolicyResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BackupPolicyController extends Controller
{
    /**
     * The user's effective policy, created with defaults on first read.
     */
    public function show(Request $request): JsonResponse
    {
        $policy = $request->user()->backupPolicy()->firstOrCreate([]);

        return ApiResponse::success(new BackupPolicyResource($policy));
    }

    /**
     * Create or replace the user's policy.
     */
    public function update(UpdateBackupPolicyRequest $request): JsonResponse
    {
        $policy = $request->user()->backupPolicy()->firstOrNew([]);
        $policy->replaceSettings($request->validated());

        return ApiResponse::success(new BackupPolicyResource($policy));
    }
}
