<?php

namespace App\Models;

use App\Enums\BackupSessionStatus;
use App\Exceptions\InvalidStateTransitionException;
use Database\Factories\BackupSessionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BackupSession extends Model
{
    /** @use HasFactory<BackupSessionFactory> */
    use HasFactory;

    protected $fillable = [
        'client_session_id',
        'started_at',
        'files_discovered',
    ];

    /**
     * Counters default to zero in memory as well as in the database, so a newly
     * created session serializes correctly before it is reloaded.
     */
    protected $attributes = [
        'status' => 'open',
        'files_discovered' => 0,
        'files_uploaded' => 0,
        'files_failed' => 0,
        'bytes_uploaded' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BackupSessionStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'files_discovered' => 'integer',
            'files_uploaded' => 'integer',
            'files_failed' => 'integer',
            'bytes_uploaded' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BackupSession $session): void {
            if (empty($session->public_id)) {
                $session->public_id = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<BackupSession>  $query
     * @return Builder<BackupSession>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function canTransitionTo(BackupSessionStatus $status): bool
    {
        return $this->status->canTransitionTo($status);
    }

    public function transitionTo(BackupSessionStatus $status): void
    {
        if (! $this->canTransitionTo($status)) {
            throw new InvalidStateTransitionException(sprintf(
                'A backup session cannot move from %s to %s.',
                $this->status->value,
                $status->value,
            ));
        }

        $this->status = $status;
    }

    public function startProcessing(): void
    {
        $this->transitionTo(BackupSessionStatus::Processing);
        $this->save();
    }

    public function recordSuccessfulUpload(int $sizeBytes): void
    {
        $this->files_uploaded++;
        $this->bytes_uploaded += max(0, $sizeBytes);
        $this->save();
    }

    public function recordFailedUpload(): void
    {
        $this->files_failed++;
        $this->save();
    }

    public function complete(): void
    {
        $this->transitionTo(BackupSessionStatus::Completed);
        $this->completed_at = now();
        $this->save();
    }

    public function markPartial(string $summary): void
    {
        $this->transitionTo(BackupSessionStatus::Partial);
        $this->error_summary = $summary;
        $this->save();
    }

    public function fail(string $summary): void
    {
        $this->transitionTo(BackupSessionStatus::Failed);
        $this->error_summary = $summary;
        $this->save();
    }

    public function cancel(): void
    {
        $this->transitionTo(BackupSessionStatus::Cancelled);
        $this->completed_at = now();
        $this->save();
    }

    public function reopenForRetry(): void
    {
        // Retry is only meaningful for sessions that ended unsuccessfully, even
        // though the state machine also permits open -> processing directly.
        if (! in_array($this->status, [BackupSessionStatus::Failed, BackupSessionStatus::Partial], true)) {
            throw new InvalidStateTransitionException(sprintf(
                'A backup session in %s cannot be retried.',
                $this->status->value,
            ));
        }

        $this->transitionTo(BackupSessionStatus::Processing);
        $this->error_summary = null;
        $this->completed_at = null;
        $this->save();
    }

    public function completionPercentage(): float
    {
        if ($this->files_discovered <= 0) {
            return $this->status === BackupSessionStatus::Completed ? 100.0 : 0.0;
        }

        return min(100.0, round($this->files_uploaded / $this->files_discovered * 100, 1));
    }
}
