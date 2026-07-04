<?php

namespace App\Notifications;

use App\Models\FileVersion;
use Illuminate\Notifications\Notification;

class IndexingFailed extends Notification
{
    public function __construct(
        public readonly FileVersion $version,
        public readonly string $failureCode,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return 'indexing_failed';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'indexing_failed',
            'file_id' => $this->version->file->public_id,
            'name' => $this->version->file->name,
            'version_number' => $this->version->version_number,
            'failure_code' => $this->failureCode,
            'message' => sprintf('Indexing "%s" could not be completed.', $this->version->file->name),
        ];
    }
}
