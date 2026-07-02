<?php

namespace App\Enums;

enum BackupSessionStatus: string
{
    case Open = 'open';
    case Processing = 'processing';
    case Completed = 'completed';
    case Partial = 'partial';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /**
     * The statuses this status is allowed to transition into.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::Processing, self::Completed, self::Cancelled],
            self::Processing => [self::Completed, self::Partial, self::Failed, self::Cancelled],
            self::Partial, self::Failed => [self::Processing],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
