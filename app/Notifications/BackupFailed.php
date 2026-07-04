<?php

namespace App\Notifications;

use App\Models\BackupSession;
use Illuminate\Notifications\Notification;

class BackupFailed extends Notification
{
    public function __construct(public readonly BackupSession $session) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'backup_failed';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'backup_failed',
            'session_id' => $this->session->public_id,
            'files_failed' => $this->session->files_failed,
            'error_summary' => $this->session->error_summary,
            'message' => sprintf('Backup finished with %d failed file(s).', $this->session->files_failed),
        ];
    }
}
