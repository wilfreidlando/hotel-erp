<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment\Structure;

use App\Domain\Establishment\Actions\CreateBuildingAction;
use App\Domain\Establishment\Actions\CreateFloorAction;
use App\Domain\Establishment\Actions\CreateWingAction;
use App\Domain\Establishment\Actions\DeleteBuildingAction;
use App\Domain\Establishment\Actions\UpdateBuildingAction;
use App\Domain\Establishment\Models\Building;
use App\Domain\Establishment\Models\Floor;
use App\Domain\Establishment\Models\Wing;
use App\Domain\Room\Models\Room;
use App\Http\Controllers\Controller;
use App\Http\Resources\BuildingResource;
use App\Http\Resources\FloorResource;
use App\Http\Resources\RoomResource;
use App\Http\Resources\WingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint C3 — M1 (Établissements — structure physique).
 *
 * CRUD for buildings, wings, floors + the cartography endpoint
 * that groups rooms by building/wing/floor (replaces the previous
 * stub RoomController::cartography).
 */
final class StructureController extends Controller
{
    public function __construct(
        private readonly CreateBuildingAction $createBuilding,
        private readonly UpdateBuildingAction $updateBuilding,
        private readonly DeleteBuildingAction $deleteBuilding,
        private readonly CreateWingAction $createWing,
        private readonly CreateFloorAction $createFloor,
    ) {}

    // ─── Buildings ──────────────────────────────────────────────────────

    public function listBuildings(Request $request): JsonResponse
    {
        $estId = (string) $request->header('X-Establishment-Id', '');
        $buildings = Building::query()
            ->where('establishment_id', $estId)
            ->orderBy('code')
            ->get();
        return BuildingResource::collection($buildings)->response();
    }

    public function createBuilding(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:128'],
            'floors_above_ground' => ['nullable', 'integer', 'min:0', 'max:200'],
            'floors_below_ground' => ['nullable', 'integer', 'min:0', 'max:10'],
            'build_year' => ['nullable', 'integer', 'min:1800', 'max:2200'],
            'notes' => ['nullable', 'string'],
        ]);
        $building = $this->createBuilding->execute(
            code: $validated['code'],
            name: $validated['name'],
            floorsAboveGround: $validated['floors_above_ground'] ?? 0,
            floorsBelowGround: $validated['floors_below_ground'] ?? 0,
            buildYear: $validated['build_year'] ?? null,
            notes: $validated['notes'] ?? null,
        );
        return (new BuildingResource($building))->response();
    }

    public function updateBuilding(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:16'],
            'name' => ['sometimes', 'string', 'max:128'],
            'floors_above_ground' => ['sometimes', 'integer'],
            'floors_below_ground' => ['sometimes', 'integer'],
            'build_year' => ['sometimes', 'nullable', 'integer'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);
        $building = $this->updateBuilding->execute($id, $data);
        return (new BuildingResource($building))->response();
    }

    public function deleteBuilding(string $id): JsonResponse
    {
        $this->deleteBuilding->execute($id);
        return response()->json(['data' => ['deleted' => true]]);
    }

    // ─── Wings ──────────────────────────────────────────────────────────

    public function listWings(Request $request, string $buildingId): JsonResponse
    {
        $wings = Wing::query()
            ->where('building_id', $buildingId)
            ->orderBy('code')
            ->get();
        return WingResource::collection($wings)->response();
    }

    public function createWing(Request $request, string $buildingId): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:128'],
            'notes' => ['nullable', 'string'],
        ]);
        $wing = $this->createWing->execute(
            buildingId: $buildingId,
            code: $validated['code'],
            name: $validated['name'],
            notes: $validated['notes'] ?? null,
        );
        return (new WingResource($wing))->response();
    }

    // ─── Floors ─────────────────────────────────────────────────────────

    public function listFloors(Request $request, string $buildingId): JsonResponse
    {
        $floors = Floor::query()
            ->where('building_id', $buildingId)
            ->orderBy('level')
            ->get();
        return FloorResource::collection($floors)->response();
    }

    public function createFloor(Request $request, string $buildingId): JsonResponse
    {
        $validated = $request->validate([
            'level' => ['required', 'integer'],
            'wing_id' => ['nullable', 'uuid'],
            'name' => ['nullable', 'string', 'max:128'],
            'notes' => ['nullable', 'string'],
        ]);
        $floor = $this->createFloor->execute(
            buildingId: $buildingId,
            level: (int) $validated['level'],
            wingId: $validated['wing_id'] ?? null,
            name: $validated['name'] ?? null,
            notes: $validated['notes'] ?? null,
        );
        return (new FloorResource($floor))->response();
    }

    // ─── Cartography ──────────────────────────────────────────────────

    /**
     * GET /rooms/cartography — Sprint C3 update.
     * Returns rooms grouped by building → wing → floor so the back-
     * office can render a treeview (one cell per floor, columns per
     * status). The previous stub lived on RoomController and returned
     * a flat list; this version is hierarchical.
     */
    public function cartography(Request $request): JsonResponse
    {
        $estId = (string) $request->header('X-Establishment-Id', '');
        $rooms = Room::query()
            ->where('establishment_id', $estId)
            ->with('building', 'wing', 'floor')
            ->orderBy('number')
            ->get();

        $tree = $rooms->groupBy(fn (Room $r) => $r->building_id ?? 'unassigned')
            ->map(function ($roomsByBuilding, $buildingId) {
                $building = $roomsByBuilding->first()->building;
                $byWing = $roomsByBuilding->groupBy(fn (Room $r) => $r->wing_id ?? 'core');
                return [
                    'building' => $building ? [
                        'id' => $building->id,
                        'code' => $building->code,
                        'name' => $building->name,
                    ] : ['id' => $buildingId, 'code' => '?', 'name' => 'Sans bâtiment'],
                    'wings' => $byWing->map(function ($roomsByWing, $wingId) use ($roomsByBuilding) {
                        $wing = $roomsByWing->first()->wing;
                        $byFloor = $roomsByWing->groupBy(fn (Room $r) => $r->floor_id ?? 'no_floor');
                        return [
                            'wing' => $wing ? [
                                'id' => $wing->id,
                                'code' => $wing->code,
                                'name' => $wing->name,
                            ] : ['id' => $wingId, 'code' => 'core', 'name' => 'Noyau'],
                            'floors' => $byFloor->map(function ($roomsByFloor, $floorId) {
                                $floor = $roomsByFloor->first()->floor;
                                return [
                                    'floor' => $floor ? [
                                        'id' => $floor->id,
                                        'level' => $floor->level,
                                        'name' => $floor->label(),
                                    ] : ['id' => $floorId, 'level' => null, 'name' => 'Sans étage'],
                                    'rooms' => RoomResource::collection($roomsByFloor)->resolve(),
                                ];
                            })->values(),
                        ];
                    })->values(),
                ];
            })->values();

        return response()->json(['data' => $tree->values()]);
    }
}