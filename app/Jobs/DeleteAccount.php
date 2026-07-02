<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeleteAccount implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $userId) {}

    /**
     * Permanently remove the account and everything owned by it.
     *
     * Phase 2 clears tokens and the user record. Later phases extend this to
     * also delete backup files, versions, vectors, and stored objects.
     */
    public function handle(): void
    {
        $user = User::find($this->userId);

        if ($user === null) {
            return;
        }

        $user->tokens()->delete();
        $user->delete();
    }
}
