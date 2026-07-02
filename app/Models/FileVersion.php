<?php

namespace App\Models;

use App\Enums\AiIndexingStatus;
use Database\Factories\FileVersionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class FileVersion extends Model
{
    /** @use HasFactory<FileVersionFactory> */
    use HasFactory;

    protected $fillable = [
        'backup_session_id',
        'client_upload_id',
        'version_number',
        'disk',
        'storage_key',
        'original_name',
        'server_mime_type',
        'size_bytes',
        'sha256',
        'source_modified_at',
        'ai_status',
    ];

    protected $attributes = [
        'ai_status' => 'not_requested',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'size_bytes' => 'integer',
            'source_modified_at' => 'datetime',
            'ai_status' => AiIndexingStatus::class,
            'indexed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (FileVersion $version): void {
            if (empty($version->public_id)) {
                $version->public_id = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function backupSession(): BelongsTo
    {
        return $this->belongsTo(BackupSession::class);
    }

    public function contentIndex(): HasOne
    {
        return $this->hasOne(FileContentIndex::class);
    }

    /**
     * @param  Builder<FileVersion>  $query
     * @return Builder<FileVersion>
     */
    public function scopeWithAiStatus(Builder $query, AiIndexingStatus $status): Builder
    {
        return $query->where('ai_status', $status->value);
    }

    public function isCurrent(): bool
    {
        return $this->file?->latest_version_id === $this->id;
    }

    public function hasSameContentAs(FileVersion $version): bool
    {
        return $this->sha256 === $version->sha256;
    }

    public function queueForIndexing(): void
    {
        $this->clearAiFailure(false);
        $this->indexed_at = null;
        $this->setAiStatus(AiIndexingStatus::Queued);
    }

    /**
     * Advance the AI status through the linear indexing pipeline.
     */
    public function transitionAiTo(AiIndexingStatus $status): void
    {
        $this->setAiStatus($status);
    }

    public function markAiSkipped(AiIndexingStatus $status): void
    {
        $this->setAiStatus($status);
    }

    public function markAiFailed(string $code, string $safeMessage): void
    {
        $this->ai_failure_code = $code;
        $this->ai_failure_message = $safeMessage;
        $this->setAiStatus(AiIndexingStatus::Failed);
    }

    public function markIndexed(\DateTimeInterface $at): void
    {
        $this->indexed_at = $at;
        $this->clearAiFailure(false);
        $this->setAiStatus(AiIndexingStatus::Indexed);
    }

    public function clearAiFailure(bool $save = true): void
    {
        $this->ai_failure_code = null;
        $this->ai_failure_message = null;

        if ($save) {
            $this->save();
        }
    }

    private function setAiStatus(AiIndexingStatus $status): void
    {
        $this->ai_status = $status;
        $this->save();
    }
}
