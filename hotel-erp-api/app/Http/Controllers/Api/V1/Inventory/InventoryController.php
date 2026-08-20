<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Domain\Inventory\Actions\CreateInventoryCountAction;
use App\Domain\Inventory\Actions\CreateStockItemAction;
use App\Domain\Inventory\Actions\CreateStockTransferAction;
use App\Domain\Inventory\Actions\CreateStockWarehouseAction;
use App\Domain\Inventory\Actions\Inputs\CreateInventoryCountInput;
use App\Domain\Inventory\Actions\Inputs\CreateStockItemInput;
use App\Domain\Inventory\Actions\Inputs\CreateStockTransferInput;
use App\Domain\Inventory\Actions\Inputs\CreateStockWarehouseInput;
use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Actions\Inputs\SaveInventoryCountLinesInput;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Actions\SaveInventoryCountLinesAction;
use App\Domain\Inventory\Actions\ValidateInventoryCountAction;
use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Inventory\Policies\StockItemPolicy;
use App\Domain\Inventory\Services\StockValuationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Inventory\CreateInventoryCountRequest;
use App\Http\Requests\Api\V1\Inventory\CreateStockItemRequest;
use App\Http\Requests\Api\V1\Inventory\CreateStockTransferRequest;
use App\Http\Requests\Api\V1\Inventory\CreateStockWarehouseRequest;
use App\Http\Requests\Api\V1\Inventory\RecordStockMovementRequest;
use App\Http\Requests\Api\V1\Inventory\SaveInventoryCountLinesRequest;
use App\Http\Requests\Api\V1\Inventory\UpdateStockItemRequest;
use App\Http\Requests\Api\V1\Inventory\UpdateStockWarehouseRequest;
use App\Http\Resources\Inventory\StockInventoryCountResource;
use App\Http\Resources\Inventory\StockItemResource;
use App\Http\Resources\Inventory\StockLevelResource;
use App\Http\Resources\Inventory\StockMovementResource;
use App\Http\Resources\Inventory\StockTransferResource;
use App\Http\Resources\Inventory\StockWarehouseResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Module 34 — Inventory (Stocks) API.
 *
 * Multi-magasin strict avec ségrégation BAR ↔ KITCHEN (ADR-0027).
 * Toutes les actions écrivent dans la même transaction DB.
 */
final class InventoryController extends Controller
{
    /**
     * Chantier 5, Lot 6 — les six appels `$this->authorize($ability,
     * [StockItemPolicy::class, $arg])` de ce contrôleur ne pouvaient
     * jamais réellement invoquer `StockItemPolicy` : ce n'est pas un
     * modèle Eloquent enregistré (`Gate::getPolicyFor()` ne la
     * résout jamais), et `App\Http\Controllers\Controller` n'incluait
     * même pas `AuthorizesRequests` (`authorize()` était une méthode
     * inexistante — `Error` fatale systématique, avant ce lot).
     * Chaque écriture du module Inventaire a donc **toujours**
     * échoué avant ce lot, jamais détecté faute de test HTTP.
     * Invocation directe de la Policy, sans passer par le Gate.
     */
    private function authorizePolicy(string $ability, mixed $argument): void
    {
        $user = request()->user();
        if ($user === null || ! app(StockItemPolicy::class)->{$ability}($user, $argument)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    // ---- Warehouses -----------------------------------------------------

    public function listWarehouses(Request $request): JsonResponse
    {
        $warehouses = StockWarehouse::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('kind'), fn ($q, $k) => $q->where('kind', $k))
            ->orderBy('kind')
            ->orderBy('code')
            ->cursorPaginate(100);
        return StockWarehouseResource::collection($warehouses)->response();
    }

    public function createWarehouse(CreateStockWarehouseRequest $request, CreateStockWarehouseAction $action): JsonResponse
    {
        $this->authorizePolicy('manageWarehouse', $request->validated('establishment_id'));
        $input = CreateStockWarehouseInput::fromArray($request->validated());
        $warehouse = $action->execute($input);
        return (new StockWarehouseResource($warehouse))->response()->setStatusCode(201);
    }

    public function showWarehouse(string $id): JsonResponse
    {
        return (new StockWarehouseResource(StockWarehouse::findOrFail($id)))->response();
    }

    public function updateWarehouse(UpdateStockWarehouseRequest $request, string $id): JsonResponse
    {
        $warehouse = StockWarehouse::findOrFail($id);
        $warehouse->update($request->validated());
        return (new StockWarehouseResource($warehouse->fresh()))->response();
    }

    // ---- Items ----------------------------------------------------------

    public function listItems(Request $request): JsonResponse
    {
        $items = StockItem::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('kind'), fn ($q, $k) => $q->where('kind', $k))
            ->when($request->query('warehouse_id'), function ($q, $w) {
                $q->whereHas('levels', fn ($q2) => $q2->where('warehouse_id', $w));
            })
            ->when($request->query('low_stock'), function ($q) {
                $q->whereHas('levels', function ($q2) {
                    $q2->whereColumn('stock_levels.quantity_on_hand', '<=', 'stock_items.min_stock');
                });
            })
            ->orderBy('name')
            ->cursorPaginate(200);
        return StockItemResource::collection($items)->response();
    }

    public function createItem(CreateStockItemRequest $request, CreateStockItemAction $action): JsonResponse
    {
        $this->authorizePolicy('create', $request->validated('establishment_id'));
        $input = CreateStockItemInput::fromArray($request->validated());
        $item = $action->execute($input);
        return (new StockItemResource($item))->response()->setStatusCode(201);
    }

    public function showItem(string $id): JsonResponse
    {
        return (new StockItemResource(StockItem::findOrFail($id)))->response();
    }

    public function updateItem(UpdateStockItemRequest $request, string $id): JsonResponse
    {
        $item = StockItem::findOrFail($id);
        $item->update($request->validated());
        return (new StockItemResource($item->fresh()))->response();
    }

    // ---- Stock levels ---------------------------------------------------

    public function itemLevels(string $id): JsonResponse
    {
        $levels = StockLevel::query()
            ->where('stock_item_id', $id)
            ->orderBy('warehouse_id')
            ->cursorPaginate(50);
        return StockLevelResource::collection($levels)->response();
    }

    // ---- Movements ------------------------------------------------------

    public function itemMovements(string $id, Request $request): JsonResponse
    {
        $movements = StockMovement::query()
            ->where('stock_item_id', $id)
            ->when($request->query('warehouse_id'), fn ($q, $w) => $q->where('warehouse_id', $w))
            ->orderByDesc('occurred_at')
            ->cursorPaginate(100);
        return StockMovementResource::collection($movements)->response();
    }

    public function recordMovement(RecordStockMovementRequest $request, RecordStockMovementAction $action): JsonResponse
    {
        $this->authorizePolicy('recordMovement', $request->validated('establishment_id'));
        // Chantier 5, Lot 6 — `RecordStockMovementInput` est `readonly` :
        // l'affectation post-construction ci-dessous levait une
        // `Error` fatale sur CHAQUE appel (« Cannot modify readonly
        // property »), jamais détectée faute de test HTTP. L'acteur
        // est désormais fusionné dans le tableau avant construction.
        $input = RecordStockMovementInput::fromArray([
            ...$request->validated(),
            'actor_user_id' => $request->user()?->getAuthIdentifier(),
        ]);
        $movement = $action->execute($input);
        return (new StockMovementResource($movement))->response()->setStatusCode(201);
    }

    // ---- Transfers ------------------------------------------------------

    public function listTransfers(Request $request): JsonResponse
    {
        $transfers = StockTransfer::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->orderByDesc('requested_at')
            ->cursorPaginate(50);
        return StockTransferResource::collection($transfers)->response();
    }

    public function createTransfer(CreateStockTransferRequest $request, CreateStockTransferAction $action): JsonResponse
    {
        $this->authorizePolicy('transfer', $request->validated('establishment_id'));
        $input = CreateStockTransferInput::fromArray($request->validated());
        $transfer = $action->execute($input, $request->user()->getAuthIdentifier());
        return (new StockTransferResource($transfer))->response()->setStatusCode(201);
    }

    public function showTransfer(string $id): JsonResponse
    {
        return (new StockTransferResource(StockTransfer::with('lines')->findOrFail($id)))->response();
    }

    // ---- Inventory counts -----------------------------------------------

    public function listInventoryCounts(Request $request): JsonResponse
    {
        $counts = StockInventoryCount::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('warehouse_id'), fn ($q, $w) => $q->where('warehouse_id', $w))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('started_at')
            ->cursorPaginate(50);
        return StockInventoryCountResource::collection($counts)->response();
    }

    public function createInventoryCount(CreateInventoryCountRequest $request, CreateInventoryCountAction $action): JsonResponse
    {
        $this->authorizePolicy('createInventoryCount', $request->validated('establishment_id'));
        $input = CreateInventoryCountInput::fromArray($request->validated());
        $count = $action->execute($input, $request->user()->getAuthIdentifier());
        return (new StockInventoryCountResource($count))->response()->setStatusCode(201);
    }

    public function showInventoryCount(string $id): JsonResponse
    {
        return (new StockInventoryCountResource(StockInventoryCount::with('lines')->findOrFail($id)))->response();
    }

    public function saveInventoryCountLines(SaveInventoryCountLinesRequest $request, string $id, SaveInventoryCountLinesAction $action): JsonResponse
    {
        $input = SaveInventoryCountLinesInput::fromArray(['count_id' => $id, 'lines' => $request->validated()['lines']]);
        $count = $action->execute($input);
        return (new StockInventoryCountResource($count))->response();
    }

    public function validateInventoryCount(string $id, ValidateInventoryCountAction $action, Request $request): JsonResponse
    {
        $existing = StockInventoryCount::findOrFail($id);
        $this->authorizePolicy('validateInventoryCount', $existing);
        $count = $action->execute($id, $request->user()->getAuthIdentifier());
        return (new StockInventoryCountResource($count))->response();
    }

    public function cancelInventoryCount(string $id, Request $request): JsonResponse
    {
        $count = StockInventoryCount::findOrFail($id);
        $count->update([
            'cancelled_by' => $request->user()->getAuthIdentifier(),
            'cancelled_at' => now(),
        ]);
        $count->transitionTo(\App\Domain\Inventory\Enums\InventoryCountStatus::CANCELLED);
        return (new StockInventoryCountResource($count->fresh()))->response();
    }

    // ---- Dashboard / valuation -----------------------------------------

    public function valuation(Request $request, StockValuationService $service): JsonResponse
    {
        $establishmentId = $request->query('establishment_id');
        if (! $establishmentId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'VALIDATION_FAILED', 'message' => 'establishment_id is required.']],
            ], 422);
        }
        return response()->json([
            'data' => $service->valueEstablishment($establishmentId),
            'meta' => [
                'request_id' => request()->headers->get('X-Request-Id', (string) \Illuminate\Support\Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    public function itemsNeedingReorder(Request $request): JsonResponse
    {
        $items = StockItem::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('is_active', true)
            ->where('reorder_qty', '>', 0)
            ->whereHas('levels', function ($q) {
                $q->whereColumn('stock_levels.quantity_on_hand', '<=', 'stock_items.min_stock');
            })
            ->with('levels')
            ->orderBy('name')
            ->cursorPaginate(100);
        return StockItemResource::collection($items)->response();
    }

    public function dashboard(Request $request): JsonResponse
    {
        $establishmentId = $request->query('establishment_id');
        $service = app(StockValuationService::class);
        $valuation = $service->valueEstablishment($establishmentId);

        $lowStockCount = StockItem::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_active', true)
            ->whereHas('levels', function ($q) {
                $q->whereColumn('stock_levels.quantity_on_hand', '<=', 'stock_items.min_stock');
            })->count();

        $outOfStockCount = StockItem::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_active', true)
            ->whereHas('levels', function ($q) {
                $q->where('stock_levels.quantity_on_hand', '<=', 0);
            })->count();

        return response()->json([
            'data' => [
                'valuation' => $valuation,
                'low_stock_count' => $lowStockCount,
                'out_of_stock_count' => $outOfStockCount,
                'pending_inventory_counts' => StockInventoryCount::query()
                    ->where('establishment_id', $establishmentId)
                    ->whereIn('status', ['DRAFT', 'IN_PROGRESS', 'AWAITING_VALIDATION'])
                    ->count(),
            ],
            'meta' => [
                'request_id' => request()->headers->get('X-Request-Id', (string) \Illuminate\Support\Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }
}
