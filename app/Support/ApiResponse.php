<?php

namespace App\Support;

use App\Enums\ApiErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ApiResponse
{
    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    public static function success(
        mixed $data,
        array $meta = [],
        int $status = 200,
        array $headers = [],
    ): JsonResponse {
        return response()->json([
            'data' => $data,
            'meta' => self::meta($meta),
        ], $status, $headers);
    }

    /**
     * @param  array<string, list<string>>|null  $errors
     * @param  array<string, string>  $headers
     */
    public static function error(
        string $message,
        ApiErrorCode $code,
        int $status,
        ?array $errors = null,
        array $headers = [],
    ): JsonResponse {
        $payload = [
            'message' => $message,
            'code' => $code->value,
            'errors' => $errors ?? (object) [],
            'request_id' => self::requestId(),
        ];

        return response()->json($payload, $status, $headers);
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private static function meta(array $meta): array
    {
        return ['request_id' => self::requestId(), ...$meta];
    }

    private static function requestId(): ?string
    {
        $request = app()->bound('request') ? app(Request::class) : null;

        return $request?->attributes->get('request_id');
    }
}
