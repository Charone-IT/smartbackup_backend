<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteAccount implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $userId) {}

    /**
     * Permanently remove the account and everything owned by it: stored objects,
     * tokens, notifications, and (by cascade) policies, sessions, files,
     * versions, content indexes, chunks, search history, and idempotency keys.
     */
    public function handle(): void
    {
        $user = User::find($this->userId);

        if ($user === null) {
            return;
        }

        // Delete stored objects for every version (including trashed files) first;
        // the joined base table bypasses the soft-delete scope.
        DB::table('file_versions')
            ->join('files', 'files.id', '=', 'file_versions.file_id')
            ->where('files.user_id', $user->id)
            ->orderBy('file_versions.id')
            ->select('file_versions.disk', 'file_versions.storage_key')
            ->chunk(500, function ($rows): void {
                foreach ($rows as $row) {
                    Storage::disk($row->disk)->delete($row->storage_key);
                }
            });

        $user->tokens()->delete();
        $user->notifications()->delete();

        // Database foreign keys cascade the remaining owned rows on delete.
        $user->delete();
    }
}
