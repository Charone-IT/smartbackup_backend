<?php

namespace App\Jobs;

use App\Models\File;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Permanently removes a file: every stored object, then the metadata and all
 * versions (content indexes cascade in a later phase). Idempotent and retryable.
 */
class PurgeFile implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $fileId) {}

    public function handle(): void
    {
        $file = File::withTrashed()->with('versions')->find($this->fileId);

        if ($file === null) {
            return;
        }

        foreach ($file->versions as $version) {
            Storage::disk($version->disk)->delete($version->storage_key);
        }

        // forceDelete cascades to file_versions via the foreign key.
        $file->forceDelete();
    }

    public function backoff(): int
    {
        return 30;
    }
}
