<?php

namespace App\Exceptions\Ai;

use RuntimeException;

/**
 * A non-retryable indexing failure (unsupported type, empty content, invalid
 * provider output). The version is marked failed and never retried automatically.
 */
class PermanentIndexingException extends RuntimeException
{
    public function __construct(public readonly string $failureCode, string $message)
    {
        parent::__construct($message);
    }
}
