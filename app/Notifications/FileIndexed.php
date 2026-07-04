<?php

namespace App\Notifications;

use App\Models\FileVersion;
use Illuminate\Notifications\Notification;

class FileIndexed extends Notification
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
        return 'file_indexed';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'file_indexed',
            'file_id' => $this->version->file->public_id,
            'name' => $this->version->file->name,
            'version_number' => $this->version->version_number,
            'message' => sprintf('"%s" is now searchable.', $this->version->file->name),
        ];
    }
}
