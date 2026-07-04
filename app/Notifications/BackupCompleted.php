<?php

namespace App\Notifications;

use App\Models\BackupSession;
use Illuminate\Notifications\Notification;

class BackupCompleted extends Notification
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
        return 'backup_completed';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'backup_completed',
            'session_id' => $this->session->public_id,
            'files_uploaded' => $this->session->files_uploaded,
            'bytes_uploaded' => $this->session->bytes_uploaded,
            'message' => sprintf('Backup completed with %d file(s).', $this->session->files_uploaded),
        ];
    }
}
