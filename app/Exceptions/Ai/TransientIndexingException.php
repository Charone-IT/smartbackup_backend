<?php

namespace App\Exceptions\Ai;

use RuntimeException;

/**
 * A retryable indexing failure (provider/network outage). Re-thrown so the queue
 * retries with backoff; the version is only marked failed once retries run out.
 */
class TransientIndexingException extends RuntimeException
{
    public function __construct(public readonly string $failureCode, string $message)
    {
        parent::__construct($message);
    }
}
