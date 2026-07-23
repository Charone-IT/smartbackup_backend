<?php

namespace App\Services\Files;

use App\Enums\AiIndexingStatus;
use App\Models\FileVersion;
use App\Models\User;

/**
 * Decides whether a version may be AI-indexed (roadmap §7.2). Used both at
 * upload time (initial status) and again inside the job (re-check).
 */
class FileEligibilityService
{
    /**
     * The AI status a freshly uploaded version should start with.
     */
    public function initialStatus(User $user, bool $requested, string $mimeType, int $sizeBytes): AiIndexingStatus
    {
        return match (true) {
            ! $requested => AiIndexingStatus::NotRequested,
            ! $user->hasAiConsent() => AiIndexingStatus::NotConsented,
            ! $this->isSupportedType($mimeType) => AiIndexingStatus::SkippedType,
            $sizeBytes > $this->maxBytesFor($mimeType) => AiIndexingStatus::SkippedSize,
            default => AiIndexingStatus::Queued,
        };
    }

    /**
     * Re-check just before indexing (consent may have been revoked, etc.).
     * Returns a skip status, or null when the version may proceed.
     */
    public function recheck(FileVersion $version): ?AiIndexingStatus
    {
        return match (true) {
            ! $version->file->user->hasAiConsent() => AiIndexingStatus::NotConsented,
            ! $this->isSupportedType($version->server_mime_type) => AiIndexingStatus::SkippedType,
            $version->size_bytes > $this->maxBytesFor($version->server_mime_type) => AiIndexingStatus::SkippedSize,
            default => null,
        };
    }

    public function isSupportedType(string $mimeType): bool
    {
        return in_array($mimeType, (array) config('smartbackup.ai.supported_mime_types'), true);
    }

    public function isImageType(string $mimeType): bool
    {
        return str_starts_with($mimeType, 'image/');
    }

    public function maxBytes(): int
    {
        return (int) config('smartbackup.ai.max_file_bytes');
    }

    public function maxBytesFor(string $mimeType): int
    {
        return $this->isImageType($mimeType)
            ? (int) config('smartbackup.ai.image_max_file_bytes')
            : (int) config('smartbackup.ai.max_file_bytes');
    }
}
