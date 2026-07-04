<?php

namespace App\Console\Commands;

use App\Models\FileVersion;
use App\Services\Files\FileStorageService;
use Illuminate\Console\Command;

class CleanOrphanedStorage extends Command
{
    protected $signature = 'smartbackup:clean-orphaned-storage {--minutes=60 : Only remove objects older than this}';

    protected $description = 'Delete stored backup objects that are no longer referenced by any file version';

    public function handle(FileStorageService $storage): int
    {
        $disk = $storage->disk();
        $known = FileVersion::query()->pluck('storage_key')->flip();
        $cutoff = now()->subMinutes((int) $this->option('minutes'))->getTimestamp();

        $deleted = 0;

        foreach ($disk->allFiles('backups') as $key) {
            if ($known->has($key)) {
                continue;
            }

            // Skip very recent objects to avoid racing an in-flight upload.
            if ($disk->lastModified($key) > $cutoff) {
                continue;
            }

            $disk->delete($key);
            $deleted++;
        }

        $this->info("Removed {$deleted} orphaned object(s).");

        return self::SUCCESS;
    }
}
