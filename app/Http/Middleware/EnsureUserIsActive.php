<?php

namespace App\Http\Middleware;

use App\Enums\ApiErrorCode;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->is_active) {
            return ApiResponse::error(
                'This account has been suspended. Contact support for assistance.',
                ApiErrorCode::Forbidden,
                Response::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
