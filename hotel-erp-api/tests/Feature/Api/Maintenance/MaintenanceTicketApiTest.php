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
use Illuminate\Contracts\Redis\Connection as RedisConnection;
use Illuminate\Database\ConnectionInterface;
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
        // allocate the next sequence.
        //
        // Chantier 5, Lot 5 — `LamportClock` is `final` : Mockery ne
        // peut plus produire un double injectable à sa place (« marked
        // final and its methods cannot be replaced » — le double
        // n'est jamais réellement un `LamportClock`, le type-hint du
        // constructeur le rejette). Les 7 tests de ce fichier
        // échouaient tous avant ce correctif, jamais exécutés
        // jusqu'ici (même défaut que `CreateReservationActionTest`,
        // hors périmètre de ce lot). On construit une vraie instance
        // de `LamportClock`, adossée à un `redis`/`db` factices dont
        // le seul appel réel (`incr`) reste déterministe — le compteur
        // démarre au-delà de 1 pour ne jamais déclencher le chemin de
        // récupération à froid (`$value === 1`), qui exigerait de
        // simuler en plus la requête Postgres fluide.
        $counter = 1000;
        $redis = Mockery::mock(RedisConnection::class);
        $redis->shouldReceive('incr')->andReturnUsing(static function () use (&$counter): int {
            return ++$counter;
        });
        $redis->shouldReceive('get')->andReturnNull();
        $redis->shouldReceive('set')->andReturnNull();
        $redis->shouldReceive('incrby')->andReturnUsing(static function (string $key, int $by) use (&$counter): int {
            $counter += $by;
            return $counter;
        });
        $db = Mockery::mock(ConnectionInterface::class);

        $this->app->instance(LamportClock::class, new LamportClock('test-lamport', $db, $redis));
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
            // Chantier 5, Lot 5 — évite l'ambiguïté LWW du tie-break
            // seconde-près (Room::isNewerThan()) quand un blocage
            // suit la création dans le même test.
            'updated_at' => now()->subMinute(),
        ]);

        $action = app(OpenMaintenanceTicketAction::class);
        $ticket = $action->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Fuite robinet salle de bain',
            description: 'Le robinet fuit en continu depuis ce matin.',
            priority: MaintenancePriority::URGENT->value,
            is_critical: true, // Chantier 16 — Vague 2 (M2-14) : sécurité/hygiène

            expected_return_date: now()->addDays(2)->toDateString(),
            category: 'plumbing',
        ));

        $this->assertSame(MaintenanceTicketStatus::OPEN->value, $ticket->status);
        $this->assertSame(MaintenancePriority::URGENT->value, $ticket->priority);
        $this->assertSame('Fuite robinet salle de bain', $ticket->title);
        $this->assertTrue($ticket->is_critical, 'Ticket must be marked as critical.');
        $this->assertNotNull($ticket->opened_at);
        $this->assertNull($ticket->closed_at);

        $room->refresh();
        $this->assertTrue($room->status->isBlocked(), 'Room must be blocked when a critical ticket opens.');
    }

    #[Test]
    public function opening_a_non_critical_ticket_does_not_block_the_room(): void
    {
        // Chantier 16 — Vague 2 (M2-14) : seule une panne
        // **critique** (sécurité, hygiène) bloque la chambre. Une
        // ampoule grillée, une télécommande HS, une tâche de
        // maintenance ordinaire (priorité URGENT incluse) ne
        // bloquent pas la chambre — le ticket existe, le ticket a
        // une priorité, le ticket est traçable, mais la chambre
        // reste vendable. C'est la sémantique métier corrigée par
        // cette vague (avant : toute panne bloquait, cf. audit M16
        // du 17 août 2026).
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create([
            'establishment_id' => $establishment->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
            // Chantier 5, Lot 5 — évite l'ambiguïté LWW du tie-break
            // seconde-près (Room::isNewerThan()) quand un blocage
            // suit la création dans le même test.
            'updated_at' => now()->subMinute(),
        ]);

        $ticket = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Télécommande TV HS',
            description: 'Piles à remplacer.',
            priority: MaintenancePriority::NORMAL->value,
            is_critical: false,
        ));

        $this->assertSame(MaintenanceTicketStatus::OPEN->value, $ticket->status);
        $this->assertFalse($ticket->is_critical);

        $room->refresh();
        $this->assertSame(
            RoomStatus::VACANT_CLEAN,
            $room->status,
            'A non-critical ticket must not block the room — the room stays vendable.',
        );
    }

    #[Test]
    public function closing_the_only_ticket_unblocks_the_room(): void
    {
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create([
            'establishment_id' => $establishment->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
            // Chantier 5, Lot 5 — évite l'ambiguïté LWW du tie-break
            // seconde-près (Room::isNewerThan()) quand un blocage
            // suit la création dans le même test.
            'updated_at' => now()->subMinute(),
        ]);

        $ticket = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Fuite eau critique',
            description: 'Fuite au-dessus de la chambre 305.',
            priority: MaintenancePriority::URGENT->value,
            is_critical: true,

            expected_return_date: now()->addDays(2)->toDateString(),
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
    public function closing_an_already_closed_ticket_is_an_idempotent_no_op(): void
    {
        // Chantier 5, Lot 5 (ADR-0049) — corrige une incohérence :
        // `MaintenanceTicketStatus::canTransitionTo()` déclare déjà
        // CLOSED→CLOSED comme une transition valide (`$this === $next`),
        // mais l'action rejetait quand même le rejeu avant ce lot. Une
        // remontée hors-ligne rejouée après coupure sur un ticket déjà
        // clos par la même tentative n'est pas un second échec — sinon
        // la ligne resterait bloquée en `failed` dans `pending_mutations`
        // indéfiniment pour un cas déjà résolu avec succès.
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create([
            'establishment_id' => $establishment->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
            // Chantier 5, Lot 5 — évite l'ambiguïté LWW du tie-break
            // seconde-près (Room::isNewerThan()) quand un blocage
            // suit la création dans le même test.
            'updated_at' => now()->subMinute(),
        ]);

        $ticket = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Test double close',
            description: 'Tente un double close.',
            priority: MaintenancePriority::NORMAL->value,
            is_critical: true,

            expected_return_date: now()->addDays(2)->toDateString(),
        ));

        app(CloseMaintenanceTicketAction::class)->execute(
            $ticket,
            new CloseMaintenanceTicketInput($user->id, 'OK'),
        );
        $ticket->refresh();
        $closedAt = $ticket->closed_at;

        // Rejeu — ne doit ni lever, ni écraser le fait déjà écrit
        // (`closed_at`/`resolution_note` restent ceux de la première
        // fermeture, jamais ceux de la tentative rejouée).
        $again = app(CloseMaintenanceTicketAction::class)->execute(
            $ticket->fresh(),
            new CloseMaintenanceTicketInput($user->id, 'Again?'),
        );

        $this->assertSame(MaintenanceTicketStatus::CLOSED->value, $again->status);
        $this->assertSame('OK', $again->resolution_note, 'Un rejeu ne doit jamais écraser le motif déjà écrit.');
        $this->assertTrue($closedAt->equalTo($again->closed_at));
    }

    #[Test]
    public function starting_a_closed_ticket_throws(): void
    {
        // Contrairement au rejeu même-état ci-dessus, une transition
        // vers un état réellement différent depuis un état terminal
        // reste un vrai rejet — jamais absorbée silencieusement.
        $user = User::factory()->create();
        $establishment = Establishment::factory()->create();
        $room = Room::factory()->create([
            'establishment_id' => $establishment->id,
            'status' => RoomStatus::VACANT_CLEAN->value,
            // Chantier 5, Lot 5 — évite l'ambiguïté LWW du tie-break
            // seconde-près (Room::isNewerThan()) quand un blocage
            // suit la création dans le même test.
            'updated_at' => now()->subMinute(),
        ]);

        $ticket = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Test invalid transition',
            description: 'Tente de redémarrer un ticket clos.',
            priority: MaintenancePriority::NORMAL->value,
            is_critical: true,

            expected_return_date: now()->addDays(2)->toDateString(),
        ));

        app(CloseMaintenanceTicketAction::class)->execute(
            $ticket,
            new CloseMaintenanceTicketInput($user->id, 'OK'),
        );

        $this->expectException(InvalidMaintenanceTicketTransitionException::class);
        app(\App\Domain\Maintenance\Actions\StartMaintenanceTicketAction::class)->execute(
            $ticket->fresh(),
            $user->id,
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
            // Chantier 5, Lot 5 — évite l'ambiguïté LWW du tie-break
            // seconde-près (Room::isNewerThan()) quand un blocage
            // suit la création dans le même test.
            'updated_at' => now()->subMinute(),
        ]);

        $ticketA = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Issue A',
            description: 'plumbing',
            priority: MaintenancePriority::HIGH->value,
            is_critical: true,

            expected_return_date: now()->addDays(2)->toDateString(),
        ));

        $ticketB = app(OpenMaintenanceTicketAction::class)->execute(new OpenMaintenanceTicketInput(
            room_id: $room->id,
            opened_by_user_id: $user->id,
            title: 'Issue B',
            description: 'electrical',
            priority: MaintenancePriority::URGENT->value,
            is_critical: true,

            expected_return_date: now()->addDays(2)->toDateString(),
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
