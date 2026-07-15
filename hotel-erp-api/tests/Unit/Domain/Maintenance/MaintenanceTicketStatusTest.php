<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Maintenance;

use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifies the {@see MaintenanceTicketStatus} state machine.
 *
 * Module 16 contract:
 *   OPEN → IN_PROGRESS → RESOLVED → CLOSED
 *   CANCELLED reachable from any pre-terminal state
 *   CLOSED and CANCELLED are absorbing (no further transitions)
 *
 * These rules are the single source of truth for what the
 * CloseMaintenanceTicketAction + the future UpdateStatusAction will
 * accept. If a status transition must be blocked at the
 * application layer (e.g. an API tries to reopen a CLOSED ticket),
 * {@see MaintenanceTicketStatus::canTransitionTo()} is the gate.
 */
final class MaintenanceTicketStatusTest extends TestCase
{
    #[Test]
    public function terminal_states_are_closed_and_cancelled(): void
    {
        $this->assertTrue(MaintenanceTicketStatus::CLOSED->isTerminal());
        $this->assertTrue(MaintenanceTicketStatus::CANCELLED->isTerminal());
        $this->assertFalse(MaintenanceTicketStatus::OPEN->isTerminal());
        $this->assertFalse(MaintenanceTicketStatus::IN_PROGRESS->isTerminal());
        $this->assertFalse(MaintenanceTicketStatus::RESOLVED->isTerminal());
    }

    #[Test]
    public function open_can_progress_through_normal_flow(): void
    {
        $open = MaintenanceTicketStatus::OPEN;
        $this->assertTrue($open->canTransitionTo(MaintenanceTicketStatus::IN_PROGRESS));
        $this->assertTrue($open->canTransitionTo(MaintenanceTicketStatus::RESOLVED));
        $this->assertTrue($open->canTransitionTo(MaintenanceTicketStatus::CLOSED));
        $this->assertTrue($open->canTransitionTo(MaintenanceTicketStatus::CANCELLED));
    }

    #[Test]
    public function in_progress_can_only_advance_or_cancel(): void
    {
        $inProgress = MaintenanceTicketStatus::IN_PROGRESS;
        $this->assertTrue($inProgress->canTransitionTo(MaintenanceTicketStatus::RESOLVED));
        $this->assertTrue($inProgress->canTransitionTo(MaintenanceTicketStatus::CLOSED));
        $this->assertTrue($inProgress->canTransitionTo(MaintenanceTicketStatus::CANCELLED));
        // Cannot go back to OPEN.
        $this->assertFalse($inProgress->canTransitionTo(MaintenanceTicketStatus::OPEN));
    }

    #[Test]
    public function resolved_can_only_close_or_cancel(): void
    {
        $resolved = MaintenanceTicketStatus::RESOLVED;
        $this->assertTrue($resolved->canTransitionTo(MaintenanceTicketStatus::CLOSED));
        $this->assertTrue($resolved->canTransitionTo(MaintenanceTicketStatus::CANCELLED));
        // Cannot reopen after resolve.
        $this->assertFalse($resolved->canTransitionTo(MaintenanceTicketStatus::OPEN));
        $this->assertFalse($resolved->canTransitionTo(MaintenanceTicketStatus::IN_PROGRESS));
    }

    #[Test]
    public function terminal_states_absorb_further_transitions(): void
    {
        $closed = MaintenanceTicketStatus::CLOSED;
        foreach (MaintenanceTicketStatus::cases() as $next) {
            $this->assertFalse(
                $closed->canTransitionTo($next),
                "CLOSED must not transition to {$next->value}.",
            );
        }

        $cancelled = MaintenanceTicketStatus::CANCELLED;
        foreach (MaintenanceTicketStatus::cases() as $next) {
            $this->assertFalse(
                $cancelled->canTransitionTo($next),
                "CANCELLED must not transition to {$next->value}.",
            );
        }
    }

    #[Test]
    public function same_state_is_a_no_op_transition(): void
    {
        foreach (MaintenanceTicketStatus::cases() as $state) {
            $this->assertTrue(
                $state->canTransitionTo($state),
                "{$state->value} should be a no-op transition to itself.",
            );
        }
    }

    /**
     * @return array<string, array{0: MaintenanceTicketStatus, 1: MaintenanceTicketStatus, 2: bool}>
     */
    public static function transitionMatrix(): array
    {
        $cases = MaintenanceTicketStatus::cases();
        $matrix = [];
        foreach ($cases as $from) {
            foreach ($cases as $to) {
                $matrix["{$from->value}_to_{$to->value}"] = [$from, $to, $from->canTransitionTo($to)];
            }
        }
        return $matrix;
    }

    #[Test]
    #[DataProvider('transitionMatrix')]
    public function transition_matrix_is_stable(MaintenanceTicketStatus $from, MaintenanceTicketStatus $to, bool $allowed): void
    {
        $this->assertSame(
            $allowed,
            $from->canTransitionTo($to),
            "Transition {$from->value} → {$to->value} drift.",
        );
    }

    #[Test]
    public function labels_are_non_empty_strings(): void
    {
        foreach (MaintenanceTicketStatus::cases() as $state) {
            $label = $state->label();
            $this->assertIsString($label);
            $this->assertNotSame('', $label, "{$state->value} must have a non-empty label.");
        }
    }
}
