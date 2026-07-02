<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Retryable physical deletion of one stored object. Metadata is removed
 * synchronously; the object itself is cleaned up here so a storage outage does
 * not block the API response.
 */
class DeleteStoredFile implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public string $disk,
        public string $storageKey,
    ) {}

    public function handle(): void
    {
        $disk = Storage::disk($this->disk);

        if ($disk->exists($this->storageKey)) {
            $disk->delete($this->storageKey);
        }
    }

    public function backoff(): int
    {
        return 30;
    }
}
