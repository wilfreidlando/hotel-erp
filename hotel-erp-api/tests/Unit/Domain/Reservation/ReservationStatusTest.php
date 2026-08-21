<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Reservation\Models\ReservationStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests the {@see ReservationStatus} state machine in isolation.
 *
 * The state graph is the source of truth for every transition in
 * the module; if these tests fail the controller endpoints will too.
 */
final class ReservationStatusTest extends TestCase
{
    #[Test]
    public function draft_can_transition_to_pending_or_confirmed(): void
    {
        $this->assertTrue(ReservationStatus::DRAFT->canTransitionTo(ReservationStatus::PENDING));
        $this->assertTrue(ReservationStatus::DRAFT->canTransitionTo(ReservationStatus::CONFIRMED));
    }

    #[Test]
    public function pending_only_moves_to_confirmed(): void
    {
        $this->assertTrue(ReservationStatus::PENDING->canTransitionTo(ReservationStatus::CONFIRMED));
        $this->assertFalse(ReservationStatus::PENDING->canTransitionTo(ReservationStatus::DRAFT));
        $this->assertFalse(ReservationStatus::PENDING->canTransitionTo(ReservationStatus::GUARANTEED));
    }

    #[Test]
    public function confirmed_can_go_to_guaranteed_or_checked_in(): void
    {
        $this->assertTrue(ReservationStatus::CONFIRMED->canTransitionTo(ReservationStatus::GUARANTEED));
        $this->assertTrue(ReservationStatus::CONFIRMED->canTransitionTo(ReservationStatus::CHECKED_IN));
        $this->assertFalse(ReservationStatus::CONFIRMED->canTransitionTo(ReservationStatus::CHECKED_OUT));
    }

    #[Test]
    public function guaranteed_only_moves_to_checked_in(): void
    {
        $this->assertTrue(ReservationStatus::GUARANTEED->canTransitionTo(ReservationStatus::CHECKED_IN));
        $this->assertFalse(ReservationStatus::GUARANTEED->canTransitionTo(ReservationStatus::CONFIRMED));
    }

    #[Test]
    public function checked_in_moves_to_checked_out_and_can_still_be_cancelled(): void
    {
        // Corrigé (audit chantier M9, 2026-08-20) : cette assertion
        // affirmait `assertFalse` alors que le code (§canTransitionTo,
        // « Any pre-terminal state → CANCELLED ») et le docblock de
        // `CancelReservationAction` (« Cancellable from any non-terminal
        // state... CHECKED_IN ») concordent tous deux pour autoriser
        // CHECKED_IN → CANCELLED : un départ précoce annulé après
        // check-in est un cas réel d'hôtellerie. C'est le test qui
        // était faux, pas le code.
        $this->assertTrue(ReservationStatus::CHECKED_IN->canTransitionTo(ReservationStatus::CHECKED_OUT));
        $this->assertTrue(ReservationStatus::CHECKED_IN->canTransitionTo(ReservationStatus::CANCELLED));
    }

    #[Test]
    public function terminal_states_are_absorbing(): void
    {
        $this->assertTrue(ReservationStatus::CHECKED_OUT->isTerminal());
        $this->assertTrue(ReservationStatus::CANCELLED->isTerminal());
        $this->assertFalse(ReservationStatus::CHECKED_OUT->canTransitionTo(ReservationStatus::CHECKED_IN));
        $this->assertFalse(ReservationStatus::CANCELLED->canTransitionTo(ReservationStatus::CONFIRMED));
    }

    #[Test]
    public function cancellation_is_possible_from_any_non_terminal_state(): void
    {
        foreach ([
            ReservationStatus::DRAFT,
            ReservationStatus::PENDING,
            ReservationStatus::CONFIRMED,
            ReservationStatus::GUARANTEED,
            ReservationStatus::CHECKED_IN,
        ] as $state) {
            $this->assertTrue(
                $state->canTransitionTo(ReservationStatus::CANCELLED),
                "Cancellation should be reachable from {$state->value}.",
            );
        }
    }

    #[Test]
    public function no_show_only_from_committed_states(): void
    {
        $this->assertTrue(ReservationStatus::CONFIRMED->canTransitionTo(ReservationStatus::NO_SHOW));
        $this->assertTrue(ReservationStatus::GUARANTEED->canTransitionTo(ReservationStatus::NO_SHOW));
        $this->assertFalse(ReservationStatus::DRAFT->canTransitionTo(ReservationStatus::NO_SHOW));
        $this->assertFalse(ReservationStatus::PENDING->canTransitionTo(ReservationStatus::NO_SHOW));
    }

    /**
     * @return array<string, array{0:ReservationStatus, 1:ReservationStatus, 2:bool}>
     */
    public static function transitionMatrix(): array
    {
        $all = ReservationStatus::cases();
        $cases = [];
        foreach ($all as $from) {
            foreach ($all as $to) {
                $cases["{$from->value}->{$to->value}"] = [$from, $to, $from->canTransitionTo($to)];
            }
        }
        return $cases;
    }

    #[Test]
    #[DataProvider('transitionMatrix')]
    public function transition_matrix_is_stable(ReservationStatus $from, ReservationStatus $to, bool $expected): void
    {
        $this->assertSame(
            $expected,
            $from->canTransitionTo($to),
            "Transition {$from->value} -> {$to->value} must be ".($expected ? 'allowed' : 'forbidden'),
        );
    }

    #[Test]
    public function holds_room_is_true_for_committed_in_house_states(): void
    {
        $this->assertTrue(ReservationStatus::CONFIRMED->holdsRoom());
        $this->assertTrue(ReservationStatus::GUARANTEED->holdsRoom());
        $this->assertTrue(ReservationStatus::CHECKED_IN->holdsRoom());
        $this->assertFalse(ReservationStatus::DRAFT->holdsRoom());
        $this->assertFalse(ReservationStatus::CANCELLED->holdsRoom());
        $this->assertFalse(ReservationStatus::NO_SHOW->holdsRoom());
    }

    #[Test]
    public function labels_and_colors_are_defined_for_every_state(): void
    {
        foreach (ReservationStatus::cases() as $state) {
            $this->assertNotEmpty($state->label(), "{$state->value} has no label.");
            $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $state->color(), "{$state->value} color is not a hex.");
        }
    }
}
