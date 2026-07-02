<?php

namespace Tests\Unit;

use App\Enums\BackupSessionStatus;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\BackupSession;
use PHPUnit\Framework\TestCase;

class BackupSessionStateTest extends TestCase
{
    private function sessionWithStatus(BackupSessionStatus $status): BackupSession
    {
        $session = new BackupSession;
        $session->status = $status;

        return $session;
    }

    public function test_allowed_transitions_follow_the_state_machine(): void
    {
        $this->assertTrue($this->sessionWithStatus(BackupSessionStatus::Open)->canTransitionTo(BackupSessionStatus::Completed));
        $this->assertTrue($this->sessionWithStatus(BackupSessionStatus::Open)->canTransitionTo(BackupSessionStatus::Cancelled));
        $this->assertTrue($this->sessionWithStatus(BackupSessionStatus::Failed)->canTransitionTo(BackupSessionStatus::Processing));
        $this->assertTrue($this->sessionWithStatus(BackupSessionStatus::Partial)->canTransitionTo(BackupSessionStatus::Processing));
    }

    public function test_disallowed_transitions_are_rejected(): void
    {
        $this->assertFalse($this->sessionWithStatus(BackupSessionStatus::Open)->canTransitionTo(BackupSessionStatus::Failed));
        $this->assertFalse($this->sessionWithStatus(BackupSessionStatus::Completed)->canTransitionTo(BackupSessionStatus::Processing));
        $this->assertFalse($this->sessionWithStatus(BackupSessionStatus::Cancelled)->canTransitionTo(BackupSessionStatus::Completed));

        $this->assertTrue(BackupSessionStatus::Completed->isTerminal());
        $this->assertTrue(BackupSessionStatus::Cancelled->isTerminal());
    }

    public function test_transition_to_throws_on_an_invalid_move(): void
    {
        $this->expectException(InvalidStateTransitionException::class);

        $this->sessionWithStatus(BackupSessionStatus::Completed)->transitionTo(BackupSessionStatus::Processing);
    }

    public function test_completion_percentage(): void
    {
        $session = new BackupSession;
        $session->files_discovered = 10;
        $session->files_uploaded = 5;
        $this->assertSame(50.0, $session->completionPercentage());

        $session->files_uploaded = 3;
        $this->assertSame(30.0, $session->completionPercentage());

        $empty = new BackupSession;
        $empty->status = BackupSessionStatus::Open;
        $this->assertSame(0.0, $empty->completionPercentage());

        $empty->status = BackupSessionStatus::Completed;
        $this->assertSame(100.0, $empty->completionPercentage());
    }
}
