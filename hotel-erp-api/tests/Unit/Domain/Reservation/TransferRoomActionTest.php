<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reservation;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Reservation\Actions\TransferRoomAction;
use App\Domain\Reservation\Exceptions\ReservationUnavailableException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Chantier 17 (M2), Vague 3 — M9-É7 : « une chambre OCCUPIED_* n'est
 * attribuable ni à une nouvelle réservation (Vague 1, M2-É1, déjà
 * fermée sur `AssignRoomToReservationAction`) ni à un changement de
 * réservation ». Ce test couvre le second volet, sur
 * {@see TransferRoomAction} — jusqu'ici jamais exercé par aucun test.
 *
 * Vérifié avant d'écrire quoi que ce soit : `TransferRoomAction`
 * appelle déjà `Room::isAssignable()` (même source que M2-É1) avant
 * tout transfert — la règle métier existe déjà dans le code. Ce
 * chantier la prouve et la durcit (verrou anti-concurrence), il ne
 * l'invente pas.
 */
final class TransferRoomActionTest extends TestCase
{
    use RefreshDatabase;

    private const string ACTOR_ID = '0197b1c2-1111-7000-8000-000000000001';

    private Establishment $establishment;
    private Reservation $reservation;
    private Room $originRoom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->establishment = Establishment::factory()->create();
        $this->originRoom = Room::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => RoomStatus::OCCUPIED_CLEAN->value,
        ]);

        $this->reservation = Reservation::factory()
            ->checkedIn()
            ->create(['establishment_id' => $this->establishment->id]);

        ReservationLine::factory()->create([
            'establishment_id' => $this->establishment->id,
            'reservation_id' => $this->reservation->id,
            'room_id' => $this->originRoom->id,
            'status' => 'IN_HOUSE',
        ]);
    }

    private function makeTargetRoom(RoomStatus $status): Room
    {
        return Room::factory()->create([
            'establishment_id' => $this->establishment->id,
            'status' => $status->value,
        ]);
    }

    #[Test]
    public function refuses_transfer_to_an_occupied_clean_room(): void
    {
        $target = $this->makeTargetRoom(RoomStatus::OCCUPIED_CLEAN);

        $this->expectException(ReservationUnavailableException::class);

        app(TransferRoomAction::class)->execute($this->reservation, $target->id, self::ACTOR_ID);
    }

    #[Test]
    public function refuses_transfer_to_an_occupied_dirty_room(): void
    {
        $target = $this->makeTargetRoom(RoomStatus::OCCUPIED_DIRTY);

        $this->expectException(ReservationUnavailableException::class);

        app(TransferRoomAction::class)->execute($this->reservation, $target->id, self::ACTOR_ID);
    }

    #[Test]
    public function occupied_target_room_is_untouched_after_a_refused_transfer(): void
    {
        $target = $this->makeTargetRoom(RoomStatus::OCCUPIED_CLEAN);
        $originalLamport = $target->lamport_seq;

        try {
            app(TransferRoomAction::class)->execute($this->reservation, $target->id, self::ACTOR_ID);
        } catch (ReservationUnavailableException) {
            // expected
        }

        $target->refresh();
        $this->assertSame(RoomStatus::OCCUPIED_CLEAN, $target->status);
        $this->assertSame($originalLamport, $target->lamport_seq);
    }

    #[Test]
    public function transfers_successfully_to_a_vacant_clean_room(): void
    {
        $target = $this->makeTargetRoom(RoomStatus::VACANT_CLEAN);

        $result = app(TransferRoomAction::class)->execute($this->reservation, $target->id, self::ACTOR_ID, 'HVAC issue');

        $line = $result->lines()->first();
        $this->assertSame($target->id, $line->room_id);

        $target->refresh();
        $this->assertSame(RoomStatus::OCCUPIED_CLEAN, $target->status);

        $this->originRoom->refresh();
        $this->assertSame(RoomStatus::VACANT_DIRTY, $this->originRoom->status);
    }
}
