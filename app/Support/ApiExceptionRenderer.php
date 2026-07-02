<?php

namespace App\Support;

use App\Enums\ApiErrorCode;
use App\Exceptions\InvalidStateTransitionException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ApiExceptionRenderer
{
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        return match (true) {
            $exception instanceof ValidationException => ApiResponse::error(
                'The given data was invalid.',
                ApiErrorCode::ValidationFailed,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $exception->errors(),
            ),
            $exception instanceof AuthenticationException => ApiResponse::error(
                'Authentication is required.',
                ApiErrorCode::AuthenticationRequired,
                Response::HTTP_UNAUTHORIZED,
            ),
            $exception instanceof AuthorizationException => ApiResponse::error(
                'You are not allowed to perform this action.',
                ApiErrorCode::Forbidden,
                Response::HTTP_FORBIDDEN,
            ),
            $exception instanceof ModelNotFoundException => ApiResponse::error(
                'The requested resource was not found.',
                ApiErrorCode::ResourceNotFound,
                Response::HTTP_NOT_FOUND,
            ),
            $exception instanceof InvalidStateTransitionException => ApiResponse::error(
                $exception->getMessage(),
                ApiErrorCode::Conflict,
                Response::HTTP_CONFLICT,
            ),
            $exception instanceof PostTooLargeException => ApiResponse::error(
                'The upload exceeds the maximum allowed size.',
                ApiErrorCode::UploadTooLarge,
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE,
            ),
            $exception instanceof HttpExceptionInterface => self::renderHttpException($exception),
            default => ApiResponse::error(
                'An unexpected error occurred.',
                ApiErrorCode::InternalError,
                Response::HTTP_INTERNAL_SERVER_ERROR,
            ),
        };
    }

    private static function renderHttpException(HttpExceptionInterface $exception): JsonResponse
    {
        $status = $exception->getStatusCode();

        [$message, $code] = match ($status) {
            Response::HTTP_UNAUTHORIZED => [
                'Authentication is required.',
                ApiErrorCode::AuthenticationRequired,
            ],
            Response::HTTP_FORBIDDEN => [
                'You are not allowed to perform this action.',
                ApiErrorCode::Forbidden,
            ],
            Response::HTTP_NOT_FOUND => [
                'The requested resource was not found.',
                ApiErrorCode::ResourceNotFound,
            ],
            Response::HTTP_METHOD_NOT_ALLOWED => [
                'The HTTP method is not allowed for this endpoint.',
                ApiErrorCode::MethodNotAllowed,
            ],
            Response::HTTP_TOO_MANY_REQUESTS => [
                'Too many requests. Please try again later.',
                ApiErrorCode::RateLimited,
            ],
            default => [
                $status >= 500 ? 'An unexpected error occurred.' : 'The request could not be completed.',
                ApiErrorCode::InternalError,
            ],
        };

        return ApiResponse::error(
            $message,
            $code,
            $status,
            headers: $exception->getHeaders(),
        );
    }
}
