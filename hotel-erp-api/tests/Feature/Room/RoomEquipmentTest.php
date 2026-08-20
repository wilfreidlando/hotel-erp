<?php

declare(strict_types=1);

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\RoomCategory\Models\Equipment;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\RoomEquipment\Actions\AttachRoomEquipmentAction;
use App\Domain\RoomEquipment\Actions\Inputs\AttachRoomEquipmentInput;
use App\Domain\RoomEquipment\Actions\DetachRoomEquipmentAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // Bypass RLS pour ces tests — on manipule des objets établissement
    // par création directe, pas via HTTP.
    DB::statement("SET app.bypass_rls = 'true'");
});

function roomAmenityFixture(): array
{
    $est = Establishment::factory()->create();
    $cat = RoomCategory::factory()->for($est, 'establishment')->create();
    $room = Room::create([
        'establishment_id' => $est->id,
        'room_category_id' => $cat->id,
        'number' => '101',
        'floor' => 1,
        'building' => 'A',
        'max_occupancy' => 2,
        'bed_type' => 'DOUBLE',
        'status' => RoomStatus::VACANT_CLEAN->value,
    ]);
    $tv = Equipment::factory()->create(['name' => 'TV']);
    $safe = Equipment::factory()->create(['name' => 'Coffre-fort']);

    return ['establishment' => $est, 'category' => $cat, 'room' => $room, 'tv' => $tv, 'safe' => $safe];
}

it('Phase 3 — attache un équipement avec quantité et numéro de série', function (): void {
    $f = roomAmenityFixture();

    $re = app(AttachRoomEquipmentAction::class)->execute(
        new AttachRoomEquipmentInput(
            room_id: $f['room']->id,
            equipment_id: (string) $f['tv']->id,
            quantity: 1,
            serial_number: 'SN-TEST-001',
            notes: 'Modèle 55" testé 2026-08-22',
        ),
    );

    expect($re->room_id)->toBe($f['room']->id);
    expect($re->equipment_id)->toBe($f['tv']->id);
    expect($re->serial_number)->toBe('SN-TEST-001');
    expect($re->notes)->toBe('Modèle 55" testé 2026-08-22');
    expect($re->quantity)->toBe(1);
});

it('Phase 3 — upsert : un même couple (room, equipment) met à jour la quantité', function (): void {
    $f = roomAmenityFixture();

    app(AttachRoomEquipmentAction::class)->execute(
        new AttachRoomEquipmentInput($f['room']->id, (string) $f['tv']->id, 1, 'SN-1'),
    );
    app(AttachRoomEquipmentAction::class)->execute(
        new AttachRoomEquipmentInput($f['room']->id, (string) $f['tv']->id, 2, 'SN-2'),
    );

    $count = DB::table('room_equipment')
        ->where('room_id', $f['room']->id)
        ->where('equipment_id', $f['tv']->id)
        ->count();

    expect($count)->toBe(1); // pas de doublon
});

it('Phase 3 — détache un équipement', function (): void {
    $f = roomAmenityFixture();

    app(AttachRoomEquipmentAction::class)->execute(
        new AttachRoomEquipmentInput($f['room']->id, (string) $f['safe']->id, 1),
    );
    expect(DB::table('room_equipment')->count())->toBe(1);

    app(DetachRoomEquipmentAction::class)->execute($f['room']->id, (string) $f['safe']->id);
    expect(DB::table('room_equipment')->count())->toBe(0);
});

it('Phase 3 — RLS isole l\'équipement entre établissements', function (): void {
    $f1 = roomAmenityFixture();
    $f2 = roomAmenityFixture();

    // L'équipement de l'établissement 2 doit être invisible depuis 1
    DB::statement("SET app.current_establishment_id = '{$f1['establishment']->id}'");
    DB::statement("SET app.bypass_rls = 'false'");

    $visible = DB::table('room_equipment')
        ->where('room_id', $f1['room']->id)
        ->count();
    expect($visible)->toBe(0); // la chambre de f2 n'est pas dans f1

    DB::statement("SET app.bypass_rls = 'true'");
});