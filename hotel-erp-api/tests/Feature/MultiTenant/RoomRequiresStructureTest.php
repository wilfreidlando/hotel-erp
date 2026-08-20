<?php

declare(strict_types=1);

use App\Domain\Room\Exceptions\RoomWithoutStructureException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;

use function Pest\Laravel\actingAs;

/**
 * Chantier 16 — Outillage M1 (M1-7 : la structure physique précède
 * les chambres). Référence ADR-0043 §3.1.
 */
it('refuses to create a room without a building', function (): void {
    $user = actingAs('admin');

    $action = app(\App\Domain\Room\Actions\CreateRoomAction::class);

    $input = new \App\Domain\Room\Actions\Inputs\CreateRoomInput(
        number: '101',
        floor: 1,
        building: null,
        wing: null,
        area_sqm: 22.0,
        max_occupancy: 2,
        bed_type: 'DOUBLE',
        room_category_id: null,
        notes: null,
        created_offline: false,
        terminal_id: null,
        actor_id: $user->id,
    );

    expect(fn () => $action->execute($input))
        ->toThrow(RoomWithoutStructureException::class);
});

it('refuses to create a room without a floor', function (): void {
    $user = actingAs('admin');

    $action = app(\App\Domain\Room\Actions\CreateRoomAction::class);

    $input = new \App\Domain\Room\Actions\Inputs\CreateRoomInput(
        number: '102',
        floor: null,
        building: 'A',
        wing: null,
        area_sqm: 22.0,
        max_occupancy: 2,
        bed_type: 'DOUBLE',
        room_category_id: null,
        notes: null,
        created_offline: false,
        terminal_id: null,
        actor_id: $user->id,
    );

    expect(fn () => $action->execute($input))
        ->toThrow(RoomWithoutStructureException::class);
});

it('creates a room when both building and floor are provided', function (): void {
    $user = actingAs('admin');

    $action = app(\App\Domain\Room\Actions\CreateRoomAction::class);

    $input = new \App\Domain\Room\Actions\Inputs\CreateRoomInput(
        number: '201',
        floor: 2,
        building: 'A',
        wing: 'Est',
        area_sqm: 24.0,
        max_occupancy: 2,
        bed_type: 'DOUBLE',
        room_category_id: null,
        notes: null,
        created_offline: false,
        terminal_id: null,
        actor_id: $user->id,
    );

    $room = $action->execute($input);

    expect($room)->toBeInstanceOf(Room::class);
    expect($room->status)->toBe(RoomStatus::VACANT_CLEAN);
    expect($room->number)->toBe('201');
});
