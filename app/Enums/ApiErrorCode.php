<?php

namespace App\Enums;

enum ApiErrorCode: string
{
    case AuthenticationRequired = 'AUTHENTICATION_REQUIRED';
    case Forbidden = 'FORBIDDEN';
    case InternalError = 'INTERNAL_ERROR';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case RateLimited = 'RATE_LIMITED';
    case ResourceNotFound = 'RESOURCE_NOT_FOUND';
    case ValidationFailed = 'VALIDATION_FAILED';
}
