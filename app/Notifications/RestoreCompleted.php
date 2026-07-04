<?php

namespace App\Notifications;

use App\Models\FileVersion;
use Illuminate\Notifications\Notification;

class RestoreCompleted extends Notification
{
    public function __construct(public readonly FileVersion $version) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'restore_completed';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'restore_completed',
            'file_id' => $this->version->file->public_id,
            'name' => $this->version->file->name,
            'version_number' => $this->version->version_number,
            'message' => sprintf('"%s" was restored as version %d.', $this->version->file->name, $this->version->version_number),
        ];
    }
}
