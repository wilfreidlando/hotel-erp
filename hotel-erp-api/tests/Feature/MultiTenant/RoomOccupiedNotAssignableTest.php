<?php

declare(strict_types=1);

use App\Domain\Room\Exceptions\RoomNotAssignableException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;

use function Pest\Laravel\actingAs;

/**
 * Chantier 17 — Outillage M2 (Vague 1 — M2-É1 fermé).
 *
 * Une chambre **occupée** n'est JAMAIS attribuable à une nouvelle
 * réservation. ADR-0046 §3.1, D-061bis, M2-10, M2-11.
 *
 * Avant la correction, `RoomStatus::isAssignable()` retournait `true`
 * pour `OCCUPIED_CLEAN` — la seule autre valeur acceptée était
 * `VACANT_CLEAN` et `VACANT_INSPECTED`. Risque de double attribution.
 *
 * Après la correction, `isAssignable()` n'accepte que `VACANT_CLEAN`
 * et `VACANT_INSPECTED`. `OCCUPIED_CLEAN` et `OCCUPIED_DIRTY` lèvent
 * `RoomNotAssignableException`.
 */

it('refuses to assign an OCCUPIED_CLEAN room (M2-É1)', function (): void {
    $user = actingAs('admin');

    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '101',
        'status' => RoomStatus::OCCUPIED_CLEAN,
    ]);
    $room->id = 'room-1';

    expect(fn () => $room->assertAssignable())
        ->toThrow(RoomNotAssignableException::class);
});

it('refuses to assign an OCCUPIED_DIRTY room (M2-É1)', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '102',
        'status' => RoomStatus::OCCUPIED_DIRTY,
    ]);
    $room->id = 'room-2';

    expect(fn () => $room->assertAssignable())
        ->toThrow(RoomNotAssignableException::class);
});

it('accepts a VACANT_CLEAN room for assignment', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '201',
        'status' => RoomStatus::VACANT_CLEAN,
    ]);
    $room->id = 'room-3';

    expect($room->assertAssignable())->toBe($room);
    expect($room->isAssignable())->toBeTrue();
});

it('accepts a VACANT_INSPECTED room for assignment', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '202',
        'status' => RoomStatus::VACANT_INSPECTED,
    ]);
    $room->id = 'room-4';

    expect($room->assertAssignable())->toBe($room);
    expect($room->isAssignable())->toBeTrue();
});

it('refuses to assign a room in housekeeping transition (vacant_dirty)', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '301',
        'status' => RoomStatus::VACANT_DIRTY,
    ]);
    $room->id = 'room-5';

    expect(fn () => $room->assertAssignable())
        ->toThrow(RoomNotAssignableException::class);
});

it('refuses to assign a room in cleaning_in_progress', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '302',
        'status' => RoomStatus::CLEANING_IN_PROGRESS,
    ]);
    $room->id = 'room-6';

    expect(fn () => $room->assertAssignable())
        ->toThrow(RoomNotAssignableException::class);
});

it('refuses to assign a blocked room', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '401',
        'status' => RoomStatus::BLOCKED,
    ]);
    $room->id = 'room-7';

    expect(fn () => $room->assertAssignable())
        ->toThrow(RoomNotAssignableException::class);
});

it('refuses to assign an out_of_service room', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '402',
        'status' => RoomStatus::OUT_OF_SERVICE,
    ]);
    $room->id = 'room-8';

    expect(fn () => $room->assertAssignable())
        ->toThrow(RoomNotAssignableException::class);
});

it('refuses to assign an out_of_order room', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '403',
        'status' => RoomStatus::OUT_OF_ORDER,
    ]);
    $room->id = 'room-9';

    expect(fn () => $room->assertAssignable())
        ->toThrow(RoomNotAssignableException::class);
});

it('reports the correct status flags for housekeeping transitions', function (): void {
    expect(RoomStatus::VACANT_DIRTY->isInHousekeeping())->toBeTrue();
    expect(RoomStatus::CLEANING_IN_PROGRESS->isInHousekeeping())->toBeTrue();
    expect(RoomStatus::VACANT_CLEAN->isInHousekeeping())->toBeFalse();
    expect(RoomStatus::OCCUPIED_CLEAN->isInHousekeeping())->toBeFalse();
    expect(RoomStatus::OCCUPIED_DIRTY->isInHousekeeping())->toBeFalse();
});

it('the exception carries the room and its current status', function (): void {
    $room = new Room([
        'establishment_id' => 'est-1',
        'number' => '501',
        'status' => RoomStatus::OCCUPIED_CLEAN,
    ]);
    $room->id = 'room-10';

    try {
        $room->assertAssignable();
        test()->fail('RoomNotAssignableException should have been thrown');
    } catch (RoomNotAssignableException $e) {
        expect($e->room)->toBe($room);
        expect($e->currentStatus)->toBe(RoomStatus::OCCUPIED_CLEAN);
    }
});