<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Maintenance;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Maintenance\Actions\CloseMaintenanceTicketAction;
use App\Domain\Maintenance\Actions\Inputs\CloseMaintenanceTicketInput;
use App\Domain\Maintenance\Actions\Inputs\OpenMaintenanceTicketInput;
use App\Domain\Maintenance\Actions\OpenMaintenanceTicketAction;
use App\Domain\Maintenance\Exceptions\InvalidMaintenanceTicketTransitionException;
use App\Domain\Maintenance\Models\MaintenancePriority;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Support\Lamport\LamportClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Feature tests for the maintenance ticket lifecycle.
 *
 * Covers the contract documented in
 * {@see \App\Domain\Maintenance\Actions\OpenMaintenanceTicketAction}
 * and {@see \App\Domain\Maintenance\Actions\CloseMaintenanceTicketAction}:
 *   - Opening a ticket transitions the room to BLOCKED.
 *   - Closing the only open ticket on a room unblocks the room.
 *   - Closing a ticket that is already CLOSED throws
 *     {@see InvalidMaintenanceTicketTransitionException}.
 *   - Two concurrent open tickets on the same room keep the room
 *     blocked until the second one is also closed.
 */
final class MaintenanceTicketApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The Maintenance actions load the affected Room with
        // `Room::find()` / `Room::findOrFail()`, both of which go
        // through the BelongsToTenant global scope. The scope refuses
        // to leak data when no TenancyContext is set, so we disable
        // tenancy for the test process — the actions themselves are
        // already tenant-agnostic (they bind establishment_id from
        // the loaded room).
        $this->app->instance('tenancy.disabled', true);

        // The test environment has no Redis (phpunit.xml does not
        // configure a REDIS_HOST). The LamportClock used by
        // BlockRoomAction / UnblockRoomAction requires Redis to
        // allocate the next sequence. Replace it with a deterministic
        // in-memory counter so the action side-effects are exercised
        // end-to-end without external services.
        $this->app->instance(LamportClock::class, Mockery::mock(LamportClock::class)
            ->shouldReceive('next')
            ->andReturnUsing(static fn (string $establishmentId, string $scope = 'global'): int => 1)
            ->getMock(),
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function opening_a_ticket_blocks_the_room(): void
    {
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create([
            'establishment_id' => $establishment->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
        ]);

        $action = app(OpenMaintenanceTicketAction::class);
        $ticket = $action->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Fuite robinet salle de bain',
            description: 'Le robinet fuit en continu depuis ce matin.',
            priority: MaintenancePriority::URGENT->value,
            category: 'plumbing',
        ));

        $this->assertSame(MaintenanceTicketStatus::OPEN->value, $ticket->status);
        $this->assertSame(MaintenancePriority::URGENT->value, $ticket->priority);
        $this->assertSame('Fuite robinet salle de bain', $ticket->title);
        $this->assertNotNull($ticket->opened_at);
        $this->assertNull($ticket->closed_at);

        $room->refresh();
        $this->assertTrue($room->status->isBlocked(), 'Room must be blocked when ticket opens.');
    }

    #[Test]
    public function closing_the_only_ticket_unblocks_the_room(): void
    {
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create([
            'establishment_id' => $establishment->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
        ]);

        $ticket = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Ampoule grillée',
            description: 'Lumière entrée HS.',
            priority: MaintenancePriority::LOW->value,
        ));

        $room->refresh();
        $this->assertTrue($room->status->isBlocked());

        app(CloseMaintenanceTicketAction::class)->execute(
            $ticket,
            new CloseMaintenanceTicketInput(
                closed_by_user_id: $user->id,
                resolution_note: 'Ampoule remplacée.',
            ),
        );

        $ticket->refresh();
        $this->assertSame(MaintenanceTicketStatus::CLOSED->value, $ticket->status);
        $this->assertNotNull($ticket->closed_at);
        $this->assertSame('Ampoule remplacée.', $ticket->resolution_note);

        $room->refresh();
        $this->assertSame(RoomStatus::VACANT_CLEAN->value, $room->status->value);
    }

    #[Test]
    public function closing_a_terminal_ticket_throws(): void
    {
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create([
            'establishment_id' => $establishment->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
        ]);

        $ticket = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Test double close',
            description: 'Tente un double close.',
            priority: MaintenancePriority::NORMAL->value,
        ));

        // First close: success.
        app(CloseMaintenanceTicketAction::class)->execute(
            $ticket,
            new CloseMaintenanceTicketInput($user->id, 'OK'),
        );

        // Second close: must throw — CLOSED is a terminal state.
        $this->expectException(InvalidMaintenanceTicketTransitionException::class);
        app(CloseMaintenanceTicketAction::class)->execute(
            $ticket->fresh(),
            new CloseMaintenanceTicketInput($user->id, 'Again?'),
        );
    }

    #[Test]
    public function two_concurrent_open_tickets_keep_room_blocked_until_last_close(): void
    {
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create([
            'establishment_id' => $establishment->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
        ]);

        $ticketA = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Issue A',
            description: 'plumbing',
            priority: MaintenancePriority::HIGH->value,
        ));

        $ticketB = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Issue B',
            description: 'electrical',
            priority: MaintenancePriority::URGENT->value,
        ));

        // Close the first ticket — the second one is still open so the
        // room must stay blocked.
        app(CloseMaintenanceTicketAction::class)->execute(
            $ticketA,
            new CloseMaintenanceTicketInput($user->id, 'Issue A resolved.'),
        );

        $room->refresh();
        $this->assertTrue($room->status->isBlocked(), 'Room must stay blocked while another ticket is open.');

        // Close the second ticket — only now should the room unblock.
        app(CloseMaintenanceTicketAction::class)->execute(
            $ticketB,
            new CloseMaintenanceTicketInput($user->id, 'Issue B resolved.'),
        );

        $room->refresh();
        $this->assertSame(RoomStatus::VACANT_CLEAN->value, $room->status->value);
    }

    #[Test]
    public function maintenance_ticket_factory_state_yields_open_ticket(): void
    {
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create(['establishment_id' => $establishment->id]);
        $ticket = MaintenanceTicket::factory()->create([
            'room_id' => $room->id,
            'establishment_id' => $establishment->id,
            'opened_by_user_id' => $user->id,
            'status' => MaintenanceTicketStatus::OPEN->value,
            'priority' => MaintenancePriority::NORMAL->value,
        ]);

        $this->assertSame(MaintenanceTicketStatus::OPEN->value, $ticket->status);
        $this->assertSame($room->id, $ticket->room_id);
        $this->assertSame($establishment->id, $ticket->establishment_id);
        $this->assertSame($user->id, $ticket->opened_by_user_id);
    }
}
