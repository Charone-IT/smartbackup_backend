<?php

namespace App\Jobs;

use App\Exceptions\Ai\PermanentIndexingException;
use App\Exceptions\Ai\TransientIndexingException;
use App\Models\FileVersion;
use App\Notifications\IndexingFailed;
use App\Services\Files\FileIndexingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

/**
 * Asynchronously extracts, describes, embeds, and indexes one file version.
 * Idempotent and overlap-guarded so retries never duplicate work.
 */
class IndexFileVersion implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $fileVersionId)
    {
        $this->onQueue('ai');
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->fileVersionId))->expireAfter(180)];
    }

    public function handle(FileIndexingService $service): void
    {
        $version = FileVersion::with('file.user')->find($this->fileVersionId);

        if ($version === null) {
            return;
        }

        try {
            $service->index($version);
        } catch (PermanentIndexingException $e) {
            // Never retried: record a stable, sanitized failure.
            $version->markAiFailed($e->failureCode, $e->getMessage());
            $version->file->user->notify(new IndexingFailed($version, $e->failureCode));
        }

        // TransientIndexingException propagates so the queue retries with backoff.
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function failed(Throwable $exception): void
    {
        $code = $exception instanceof TransientIndexingException ? $exception->failureCode : 'indexing_failed';

        $version = FileVersion::with('file.user')->find($this->fileVersionId);

        if ($version === null) {
            return;
        }

        $version->markAiFailed($code, 'Indexing failed after multiple attempts.');
        $version->file->user->notify(new IndexingFailed($version, $code));
    }
}
