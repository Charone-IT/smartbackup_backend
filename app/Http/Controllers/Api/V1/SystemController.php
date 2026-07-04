<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class SystemController extends Controller
{
    public function health(): JsonResponse
    {
        return ApiResponse::success([
            'status' => 'ok',
            'service' => config('app.name'),
            'api_version' => config('smartbackup.api.version'),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function capabilities(): JsonResponse
    {
        return ApiResponse::success([
            'api_version' => config('smartbackup.api.version'),
            'backup' => [
                'max_file_bytes' => config('smartbackup.backup.max_file_bytes'),
            ],
            'ai' => [
                'enabled' => config('smartbackup.ai.enabled'),
                'max_file_bytes' => config('smartbackup.ai.max_file_bytes'),
                'supported_mime_types' => config('smartbackup.ai.supported_mime_types'),
            ],
            'features' => [
                'authentication' => true,
                'backup_uploads' => true,
                'ai_indexing' => true,
                'ai_search' => true,
                'notifications' => true,
            ],
        ]);
    }

    public function authCheck(): JsonResponse
    {
        return ApiResponse::success([
            'authenticated' => true,
        ]);
    }
}
