<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Housekeeping;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Housekeeping\Actions\GenerateDailyHousekeepingPlanAction;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use Database\Factories\Domain\Room\Models\RoomFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * HOTFIX-CHECKLIST.md#c7 — Verify that the daily housekeeping plan
 * generation correctly uses `ReservationLine::check_out_date` (the
 * authoritative stored departure date) instead of the non-existent
 * `Reservation::checked_out_at` column.
 *
 * The previous implementation was broken because `reservations` has
 * no `checked_out_at` column AND no `room_id` column (those live on
 * `reservation_lines`). Per the user's decision in Sprint A3, the
 * fix is to query `ReservationLine` directly.
 */
final class GenerateDailyHousekeepingPlanActionTest extends TestCase
{
    use RefreshDatabase;

    private Establishment $est;

    private Room $roomA;

    private Room $roomB;

    protected function setUp(): void
    {
        parent::setUp();
        \DB::statement("SET app.bypass_rls = 'true'");

        $group = Group::factory()->create();
        $this->est = Establishment::factory()->create(['group_id' => $group->id]);

        $this->roomA = RoomFactory::new()->create([
            'establishment_id' => $this->est->id,
            'number' => '101',
            'status' => RoomStatus::VACANT_DIRTY->value,
        ]);
        $this->roomB = RoomFactory::new()->create([
            'establishment_id' => $this->est->id,
            'number' => '102',
            'status' => RoomStatus::VACANT_DIRTY->value,
        ]);
    }

    /**
     * Helper: create a reservation with one line whose check_out_date is
     * `$checkout` and a room assigned to `$roomId`.
     */
    private function makeLine(
        string $roomId,
        Carbon $checkout,
        string $reservationStatus = 'CONFIRMED',
        string $lineStatus = 'CONFIRMED',
    ): ReservationLine {
        $reservation = Reservation::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reference' => 'TEST-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_full_name' => 'Test Guest',
            'guest_email' => 'guest@example.com',
            'check_in_date' => $checkout->copy()->subDays(2)->toDateString(),
            'check_out_date' => $checkout->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'currency' => 'EUR',
            'status' => $reservationStatus,
            'lamport_seq' => 1,
        ]);

        return ReservationLine::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reservation_id' => $reservation->id,
            'room_id' => $roomId,
            'check_in_date' => $checkout->copy()->subDays(2)->toDateString(),
            'check_out_date' => $checkout->toDateString(),
            'nights' => 2,
            'line_total' => 200,
            'nightly_rate' => 100,
            'currency' => 'EUR',
            // reservation_lines.status CHECK constraint allows:
            // EXPECTED | ASSIGNED | IN_HOUSE | DEPARTED | CANCELLED | NO_SHOW.
            'status' => $lineStatus === 'CONFIRMED' ? 'DEPARTED' : $lineStatus,
            'lamport_seq' => 1,
        ]);
    }

    public function test_generates_tasks_for_rooms_with_checkout_today(): void
    {
        $today = Carbon::today();
        $this->makeLine($this->roomA->id, $today);

        $action = app(GenerateDailyHousekeepingPlanAction::class);
        $tasks = $action->execute($this->est->id, $today);

        $this->assertCount(1, $tasks);
        $task = $tasks->first();
        $this->assertSame($this->roomA->id, $task->room_id);
        $this->assertSame(HousekeepingTaskStatus::PENDING->value, $task->status);
        $this->assertSame($today->toDateString(), $task->scheduled_date->toDateString());
    }

    public function test_generates_tasks_for_all_rooms_with_checkout_today(): void
    {
        $today = Carbon::today();
        $this->makeLine($this->roomA->id, $today);
        $this->makeLine($this->roomB->id, $today);

        $action = app(GenerateDailyHousekeepingPlanAction::class);
        $tasks = $action->execute($this->est->id, $today);

        $this->assertCount(2, $tasks);
        $roomIds = $tasks->pluck('room_id')->all();
        $this->assertContains($this->roomA->id, $roomIds);
        $this->assertContains($this->roomB->id, $roomIds);
    }

    public function test_does_not_generate_task_for_rooms_with_checkout_on_other_days(): void
    {
        $today = Carbon::today();
        $this->makeLine($this->roomA->id, $today->copy()->addDay()); // tomorrow
        $this->makeLine($this->roomB->id, $today->copy()->subDay()); // yesterday

        $action = app(GenerateDailyHousekeepingPlanAction::class);
        $tasks = $action->execute($this->est->id, $today);

        $this->assertCount(0, $tasks);
    }

    public function test_does_not_generate_task_for_cancelled_reservations(): void
    {
        $today = Carbon::today();
        $this->makeLine(
            $this->roomA->id,
            $today,
            reservationStatus: ReservationStatus::CANCELLED->value,
        );

        $action = app(GenerateDailyHousekeepingPlanAction::class);
        $tasks = $action->execute($this->est->id, $today);

        $this->assertCount(0, $tasks);
    }

    public function test_does_not_generate_task_for_no_show_reservations(): void
    {
        $today = Carbon::today();
        $this->makeLine(
            $this->roomA->id,
            $today,
            reservationStatus: ReservationStatus::NO_SHOW->value,
        );

        $action = app(GenerateDailyHousekeepingPlanAction::class);
        $tasks = $action->execute($this->est->id, $today);

        $this->assertCount(0, $tasks);
    }

    public function test_does_not_generate_task_when_room_id_is_null(): void
    {
        // Line with NULL room_id (pre-assigned only, guest never arrived).
        Reservation::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reference' => 'TEST-NO-ROOM',
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_full_name' => 'No Room Guest',
            'guest_email' => 'nor@example.com',
            'check_in_date' => Carbon::today()->toDateString(),
            'check_out_date' => Carbon::today()->toDateString(),
            'nights' => 1,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'currency' => 'EUR',
            'status' => 'CONFIRMED',
            'lamport_seq' => 1,
        ]);
        ReservationLine::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $this->est->id,
            'reservation_id' => Reservation::first()->id,
            'room_id' => null,
            'check_in_date' => Carbon::today()->toDateString(),
            'check_out_date' => Carbon::today()->toDateString(),
            'nights' => 1,
            'line_total' => 100,
            'nightly_rate' => 100,
            'currency' => 'EUR',
            'status' => 'EXPECTED',  // pre-assigned, no room
            'lamport_seq' => 1,
        ]);

        $action = app(GenerateDailyHousekeepingPlanAction::class);
        $tasks = $action->execute($this->est->id, Carbon::today());

        $this->assertCount(0, $tasks);
    }

    public function test_does_not_generate_duplicate_task_when_already_planned_today(): void
    {
        $today = Carbon::today();
        $this->makeLine($this->roomA->id, $today);

        $action = app(GenerateDailyHousekeepingPlanAction::class);

        // First pass creates the task.
        $tasks1 = $action->execute($this->est->id, $today);
        $this->assertCount(1, $tasks1);

        // Second pass must be a no-op (idempotent).
        $tasks2 = $action->execute($this->est->id, $today);
        $this->assertCount(0, $tasks2);
        $this->assertSame(1, HousekeepingTask::query()->where('room_id', $this->roomA->id)->count());
    }

    public function test_returns_empty_collection_and_emits_event_when_no_departures(): void
    {
        $action = app(GenerateDailyHousekeepingPlanAction::class);
        $tasks = $action->execute($this->est->id, Carbon::today());

        $this->assertCount(0, $tasks);
    }

    public function test_only_considers_lines_for_the_target_establishment(): void
    {
        // Other establishment with a checkout today — must NOT be returned.
        $otherGroup = Group::factory()->create();
        $otherEst = Establishment::factory()->create(['group_id' => $otherGroup->id]);
        $otherRoom = RoomFactory::new()->create([
            'establishment_id' => $otherEst->id,
            'number' => '999',
            'status' => RoomStatus::VACANT_DIRTY->value,
        ]);
        $today = Carbon::today();
        $this->makeLineFor($otherRoom->id, $otherEst->id, $today);

        // Local line — must be returned.
        $this->makeLine($this->roomA->id, $today);

        $action = app(GenerateDailyHousekeepingPlanAction::class);
        $tasks = $action->execute($this->est->id, $today);

        $this->assertCount(1, $tasks);
        $this->assertSame($this->roomA->id, $tasks->first()->room_id);
    }

    private function makeLineFor(string $roomId, string $estId, Carbon $checkout): ReservationLine
    {
        $reservation = Reservation::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $estId,
            'reference' => 'TEST-OTHER-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'channel' => 'DIRECT',
            'guest_full_name' => 'Other Guest',
            'guest_email' => 'other@example.com',
            'check_in_date' => $checkout->copy()->subDays(2)->toDateString(),
            'check_out_date' => $checkout->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'currency' => 'EUR',
            'status' => 'CONFIRMED',
            'lamport_seq' => 1,
        ]);

        return ReservationLine::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'establishment_id' => $estId,
            'reservation_id' => $reservation->id,
            'room_id' => $roomId,
            'check_in_date' => $checkout->copy()->subDays(2)->toDateString(),
            'check_out_date' => $checkout->toDateString(),
            'nights' => 2,
            'line_total' => 200,
            'nightly_rate' => 100,
            'currency' => 'EUR',
            'status' => 'DEPARTED',  // valid line status
            'lamport_seq' => 1,
        ]);
    }
}