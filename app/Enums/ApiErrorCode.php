<?php

namespace App\Enums;

enum ApiErrorCode: string
{
    case AiUnavailable = 'AI_UNAVAILABLE';
    case AuthenticationRequired = 'AUTHENTICATION_REQUIRED';
    case ChecksumMismatch = 'CHECKSUM_MISMATCH';
    case Conflict = 'CONFLICT';
    case Forbidden = 'FORBIDDEN';
    case InternalError = 'INTERNAL_ERROR';
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case RateLimited = 'RATE_LIMITED';
    case ResourceNotFound = 'RESOURCE_NOT_FOUND';
    case UnsupportedFileType = 'UNSUPPORTED_FILE_TYPE';
    case UploadTooLarge = 'UPLOAD_TOO_LARGE';
    case ValidationFailed = 'VALIDATION_FAILED';
}
