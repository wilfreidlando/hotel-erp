<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Domain\Inventory\Actions\CreateInventoryCountAction;
use App\Domain\Inventory\Actions\CreateStockItemAction;
use App\Domain\Inventory\Actions\CreateStockTransferAction;
use App\Domain\Inventory\Actions\CreateStockItemCategoryAction;
use App\Domain\Inventory\Actions\CreateStockWarehouseAction;
use App\Domain\Inventory\Actions\DeleteStockItemCategoryAction;
use App\Domain\Inventory\Actions\Inputs\CreateInventoryCountInput;
use App\Domain\Inventory\Actions\Inputs\CreateStockItemInput;
use App\Domain\Inventory\Actions\Inputs\CreateStockTransferInput;
use App\Domain\Inventory\Actions\Inputs\CreateStockWarehouseInput;
use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Actions\Inputs\SaveInventoryCountLinesInput;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Actions\SaveInventoryCountLinesAction;
use App\Domain\Inventory\Actions\ValidateInventoryCountAction;
use App\Domain\Inventory\Enums\InventoryCountStatus;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Enums\StockTransferStatus;
use App\Domain\Inventory\Models\EstablishmentInventorySettings;
use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockItemCategory;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Inventory\Policies\StockItemPolicy;
use App\Domain\Inventory\Services\StockValuationService;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Inventory\CreateInventoryCountRequest;
use App\Http\Requests\Api\V1\Inventory\CreateStockItemRequest;
use App\Http\Requests\Api\V1\Inventory\CreateStockTransferRequest;
use App\Http\Requests\Api\V1\Inventory\CreateStockWarehouseRequest;
use App\Http\Requests\Api\V1\Inventory\RecordStockMovementRequest;
use App\Http\Requests\Api\V1\Inventory\SaveInventoryCountLinesRequest;
use App\Http\Requests\Api\V1\Inventory\UpdateInventorySettingsRequest;
use App\Http\Requests\Api\V1\Inventory\UpdateStockItemRequest;
use App\Http\Requests\Api\V1\Inventory\UpdateStockWarehouseRequest;
use App\Http\Resources\Inventory\EstablishmentInventorySettingsResource;
use App\Http\Resources\Inventory\StockInventoryCountResource;
use App\Http\Resources\Inventory\StockItemResource;
use App\Http\Resources\Inventory\StockLevelResource;
use App\Http\Resources\Inventory\StockMovementResource;
use App\Http\Resources\Inventory\StockTransferResource;
use App\Http\Resources\Inventory\StockWarehouseResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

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
        if ($user === null) {
            throw new AuthorizationException('This action is unauthorized.');
        }
        if (! app(StockItemPolicy::class)->{$ability}($user, $argument)) {
            Log::warning('StockItemPolicy denied', [
                'user_id' => $user->id,
                'ability' => $ability,
                'argument' => is_object($argument) ? $argument->id ?? null : $argument,
            ]);
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    // ---- Warehouses -----------------------------------------------------

    public function listWarehouses(Request $request): JsonResponse
    {
        $warehouses = StockWarehouse::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('kind'), fn ($q, $k) => $q->where('kind', $k))
            ->when($request->boolean('active_only'), fn ($q) => $q->where('is_active', true))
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
        $this->authorizePolicy('manageWarehouse', $warehouse->establishment_id);
        $warehouse->update($request->validated());
        return (new StockWarehouseResource($warehouse->fresh()))->response();
    }

    public function destroyWarehouse(string $id): JsonResponse
    {
        $warehouse = StockWarehouse::findOrFail($id);
        $this->authorizePolicy('manageWarehouse', $warehouse->establishment_id);

        // Blocage si le magasin contient encore du stock ou des niveaux non nuls.
        $nonZero = StockLevel::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('quantity_on_hand', '!=', 0)
            ->exists();
        if ($nonZero) {
            throw new RuntimeException(
                'Impossible de supprimer un entrepôt contenant encore du stock. '
                . 'Videz ou transférez le stock avant suppression.',
            );
        }
        $warehouse->delete();
        return response()->json(['data' => ['deleted' => true]]);
    }

    // ---- Items ----------------------------------------------------------

    public function listItems(Request $request): JsonResponse
    {
        $query = StockItem::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('kind'), fn ($q, $k) => $q->where('kind', $k))
            ->when($request->query('is_active') !== null, function ($q) use ($request) {
                $q->where('is_active', $request->boolean('is_active'));
            })
            ->when($request->query('is_perishable') !== null, function ($q) use ($request) {
                $q->where('is_perishable', $request->boolean('is_perishable'));
            })
            ->when($request->query('track_lots') !== null, function ($q) use ($request) {
                $q->where('track_lots', $request->boolean('track_lots'));
            })
            ->when($request->query('warehouse_id'), function ($q, $w) {
                $q->whereHas('levels', fn ($q2) => $q2->where('warehouse_id', $w));
            })
            ->when($request->query('low_stock') && $request->boolean('low_stock'), function ($q) {
                // Low-stock per default-warehouse level: each line of stock_items
                // joined with stock_levels filtered by quantity_on_hand <= min_stock.
                $q->whereHas('levels', function ($q2) {
                    $q2->whereColumn('stock_levels.quantity_on_hand', '<=', 'stock_items.min_stock');
                });
            })
            ->when($request->query('search'), function ($q, $s) {
                $needle = '%' . $s . '%';
                $q->where(function ($q2) use ($needle) {
                    $q2->where('name', 'ilike', $needle)
                        ->orWhere('sku', 'ilike', $needle)
                        ->orWhere('barcode', 'ilike', $needle);
                });
            });

        // Eager-load levels when `include=levels` so the list page does
        // not have to issue N+1 follow-up requests.
        if ($request->query('include') === 'levels') {
            $query->with('levels');
        }

        $items = $query->orderBy('name')->cursorPaginate(200);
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
        $item = StockItem::with('levels')->findOrFail($id);
        return (new StockItemResource($item))->response();
    }

    public function updateItem(UpdateStockItemRequest $request, string $id): JsonResponse
    {
        $item = StockItem::findOrFail($id);
        $this->authorizePolicy('update', $item);
        $item->update($request->validated());
        return (new StockItemResource($item->fresh()))->response();
    }

    public function destroyItem(string $id): JsonResponse
    {
        $item = StockItem::findOrFail($id);
        $this->authorizePolicy('delete', $item);

        // Audit M34 — refuse to hard-delete an item that still has stock
        // movements, force the operator to soft-delete (archive) instead.
        $hasMovements = StockMovement::query()
            ->where('stock_item_id', $item->id)
            ->exists();
        if ($hasMovements) {
            throw new RuntimeException(
                "Impossible de supprimer un article qui a déjà reçu des mouvements. : "
                . 'Archivez-le (désactivation) à la place — son historique est conservé.',
            );
        }
        $item->forceDelete();
        return response()->json(['data' => ['deleted' => true]]);
    }

    public function archiveItem(string $id): JsonResponse
    {
        $item = StockItem::findOrFail($id);
        $this->authorizePolicy('delete', $item);
        $item->update(['is_active' => false]);
        return (new StockItemResource($item->fresh()))->response();
    }

    public function restoreItem(string $id): JsonResponse
    {
        $item = StockItem::findOrFail($id);
        $this->authorizePolicy('delete', $item);
        $item->update(['is_active' => true]);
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

    public function listMovements(Request $request): JsonResponse
    {
        // Audit M34 Lot F — endpoint global pour la page "Mouvements" :
        // élimine le N+1 (1+N avant, 1 requête désormais). Filtres
        // supportés : establishment_id, warehouse_id, stock_item_id,
        // type, source_type, date_from, date_to, direction (in|out),
        // search (sur reason).
        $query = StockMovement::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('warehouse_id'), fn ($q, $w) => $q->where('warehouse_id', $w))
            ->when($request->query('stock_item_id'), fn ($q, $s) => $q->where('stock_item_id', $s))
            ->when($request->query('type'), function ($q, $t) {
                if (is_array($t)) {
                    return $q->whereIn('type', $t);
                }
                return $q->where('type', $t);
            })
            ->when($request->query('source_type'), fn ($q, $s) => $q->where('source_type', $s))
            ->when($request->query('direction') === 'in', fn ($q) => $q->where('quantity', '>', 0))
            ->when($request->query('direction') === 'out', fn ($q) => $q->where('quantity', '<', 0))
            ->when($request->query('date_from'), fn ($q, $d) => $q->where('occurred_at', '>=', $d))
            ->when($request->query('date_to'), fn ($q, $d) => $q->where('occurred_at', '<=', $d))
            ->when($request->query('search'), function ($q, $s) {
                $needle = '%' . $s . '%';
                $q->where('reason', 'ilike', $needle);
            });

        $movements = $query
            ->orderByDesc('occurred_at')
            ->orderByDesc('lamport_seq')
            ->cursorPaginate(100);
        return StockMovementResource::collection($movements)->response();
    }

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
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->with('lines')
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

    public function cancelTransfer(string $id): JsonResponse
    {
        $transfer = StockTransfer::findOrFail($id);
        $this->authorizePolicy('transfer', $transfer->establishment_id);
        if ($transfer->status === StockTransferStatus::COMPLETED) {
            throw new RuntimeException(
                'Un transfert effectué ne peut pas être annulé : créez un transfert inverse.',
            );
        }
        if ($transfer->status === StockTransferStatus::CANCELLED) {
            return (new StockTransferResource($transfer->fresh('lines')))->response();
        }
        $transfer->update([
            'status' => StockTransferStatus::CANCELLED,
            'completed_by' => request()->user()?->getAuthIdentifier(),
            'completed_at' => now(),
        ]);
        return (new StockTransferResource($transfer->fresh('lines')))->response();
    }

    // ---- Inventory counts -----------------------------------------------

    public function listInventoryCounts(Request $request): JsonResponse
    {
        // Lot C — eager-load lines + count lines so the list page does
        // not show "0 articles" for every row.
        $counts = StockInventoryCount::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('warehouse_id'), fn ($q, $w) => $q->where('warehouse_id', $w))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->withCount('lines')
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

    /**
     * Lot C — list the lots (batch numbers + quantities + expiry) of
     * an article. Aggregated by lot_reference across all warehouses
     * of the establishment. Returns 200 with `data: []` if the article
     * is not lot-tracked.
     */
    public function itemLots(string $id): JsonResponse
    {
        $item = StockItem::findOrFail($id);
        $rows = DB::table('stock_lot_movements as slm')
            ->join('stock_movements as sm', 'sm.id', '=', 'slm.movement_id')
            ->where('slm.stock_item_id', $id)
            ->where('sm.establishment_id', $item->establishment_id)
            ->whereNull('sm.deleted_at')
            ->groupBy('slm.lot_reference', 'slm.expiry_date')
            ->orderBy('slm.expiry_date')
            ->select([
                'slm.lot_reference',
                'slm.expiry_date',
                DB::raw('SUM(slm.quantity) as quantity'),
            ])
            ->get()
            ->map(function ($r) {
                return [
                    'lot_reference' => $r->lot_reference,
                    'quantity' => (string) $r->quantity,
                    'expiry_date' => $r->expiry_date,
                ];
            })
            ->all();
        return response()->json(['data' => $rows]);
    }

    public function showInventoryCount(string $id): JsonResponse
    {
        return (new StockInventoryCountResource(
            StockInventoryCount::with('lines')->findOrFail($id),
        ))->response();
    }

    public function saveInventoryCountLines(SaveInventoryCountLinesRequest $request, string $id, SaveInventoryCountLinesAction $action): JsonResponse
    {
        $count = StockInventoryCount::findOrFail($id);
        $this->authorizePolicy('createInventoryCount', $count->establishment_id);
        $input = SaveInventoryCountLinesInput::fromArray([
            'count_id' => $id,
            'lines' => $request->validated()['lines'],
        ]);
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
        $this->authorizePolicy('validateInventoryCount', $count);
        if ($count->status === InventoryCountStatus::VALIDATED) {
            throw new RuntimeException('Un inventaire validé est immuable.');
        }
        if ($count->status === InventoryCountStatus::CANCELLED) {
            return (new StockInventoryCountResource($count->fresh('lines')))->response();
        }
        $count->update([
            'cancelled_by' => $request->user()->getAuthIdentifier(),
            'cancelled_at' => now(),
        ]);
        $count->transitionTo(InventoryCountStatus::CANCELLED);
        return (new StockInventoryCountResource($count->fresh('lines')))->response();
    }

    public function inventoryCountLines(string $id): JsonResponse
    {
        // Lot C — endpoint dédié pour charger la liste d'articles
        // attendus dans un entrepôt, utilisé pour pré-remplir la
        // grille de comptage.
        $count = StockInventoryCount::findOrFail($id);
        $warehouseId = $count->warehouse_id;
        $lines = DB::table('stock_levels as sl')
            ->join('stock_items as si', 'si.id', '=', 'sl.stock_item_id')
            ->where('sl.warehouse_id', $warehouseId)
            ->where('si.establishment_id', $count->establishment_id)
            ->orderBy('si.name')
            ->select([
                'si.id as stock_item_id',
                'si.sku',
                'si.name',
                'si.unit',
                'si.kind',
                DB::raw('sl.quantity_on_hand as theoretical_qty'),
            ])
            ->get();
        return response()->json([
            'data' => $lines,
            'meta' => [
                'count_id' => $count->id,
                'warehouse_id' => $warehouseId,
            ],
        ]);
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
        // Audit M34 — sans la garde `reorder_qty > 0` qui filtrait
        // silencieusement la totalité des articles, et en intégrant
        // les items actifs uniquement.
        $items = StockItem::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('is_active', true)
            ->whereHas('levels', function ($q) {
                $q->where(function ($q2) {
                    $q2->whereColumn('stock_levels.quantity_on_hand', '<=', 'stock_items.min_stock')
                        ->orWhere('stock_levels.quantity_on_hand', '<=', 0);
                });
            })
            ->with('levels')
            ->orderBy('name')
            ->cursorPaginate(100);
        return StockItemResource::collection($items)->response();
    }

    /**
     * M34.4 — péremption et rappels.
     *
     * Read-only aggregation against the `stock_lot_levels` view.
     * Powers the "Péremption prochaine" widget on the inventory
     * dashboard and the "Lots périmés" badge in the sidebar.
     *
     *   `count_per_lot`     = total tracked lots (perishable + lot-tracked)
     *   `count_expiring_7d` = lots with expiry in the next 7 days
     *   `count_expiring_30d` = lots with expiry in the next 30 days
     *   `count_expired`      = lots whose expiry has passed
     *   `value_expired`      = XAF value (cost) of expired lots still on hand
     *   `lots`               = up to 50 lots expiring within [J-7, J+30],
     *                          with `days_remaining` computed in SQL.
     */
    public function expiryStats(Request $request): JsonResponse
    {
        $establishmentId = $request->query('establishment_id');
        if (! $establishmentId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'VALIDATION_FAILED', 'message' => 'establishment_id is required.']],
            ], 422);
        }

        $today = \Carbon\Carbon::today();

        // Lot-tracked perishable articles — drive the bulk of the
        // counters. View-based aggregation so the cost is one query.
        $lotRow = DB::table('stock_lot_levels as sll')
            ->join('stock_items as si', 'si.id', '=', 'sll.stock_item_id')
            ->where('si.establishment_id', $establishmentId)
            ->where('si.is_perishable', true)
            ->where('si.track_lots', true)
            ->selectRaw('
                COUNT(*) AS count_per_lot,
                COUNT(*) FILTER (WHERE sll.expiry_date >= ? AND sll.expiry_date < ?) AS count_expiring_7d,
                COUNT(*) FILTER (WHERE sll.expiry_date >= ? AND sll.expiry_date < ?) AS count_expiring_30d,
                COUNT(*) FILTER (WHERE sll.expiry_date < ?) AS count_expired,
                COALESCE(SUM(sll.quantity_on_hand * si.cost_price) FILTER (WHERE sll.expiry_date < ?), 0) AS value_expired
            ', [
                $today->toDateString(),
                $today->copy()->addDays(7)->toDateString(),
                $today->toDateString(),
                $today->copy()->addDays(30)->toDateString(),
                $today->toDateString(),
                $today->toDateString(),
            ])
            ->first();

        // Non-lot-tracked perishable articles — `default_expiry_date`
        // applies to the whole article. One row per (item, warehouse)
        // where stock is positive.
        $itemRow = DB::table('stock_items as si')
            ->join('stock_levels as sl', 'sl.stock_item_id', '=', 'si.id')
            ->where('si.establishment_id', $establishmentId)
            ->where('si.is_perishable', true)
            ->where('si.track_lots', false)
            ->whereNotNull('si.default_expiry_date')
            ->where('sl.quantity_on_hand', '>', 0)
            ->selectRaw('
                COUNT(*) AS count_items,
                COUNT(*) FILTER (WHERE si.default_expiry_date >= ? AND si.default_expiry_date < ?) AS count_expiring_7d,
                COUNT(*) FILTER (WHERE si.default_expiry_date >= ? AND si.default_expiry_date < ?) AS count_expiring_30d,
                COUNT(*) FILTER (WHERE si.default_expiry_date < ?) AS count_expired,
                COALESCE(SUM(sl.quantity_on_hand * si.cost_price) FILTER (WHERE si.default_expiry_date < ?), 0) AS value_expired
            ', [
                $today->toDateString(),
                $today->copy()->addDays(7)->toDateString(),
                $today->toDateString(),
                $today->copy()->addDays(30)->toDateString(),
                $today->toDateString(),
                $today->toDateString(),
            ])
            ->first();

        $lots = DB::table('stock_lot_levels as sll')
            ->join('stock_items as si', 'si.id', '=', 'sll.stock_item_id')
            ->join('stock_movements as sm', 'sm.id', '=', 'sll.last_movement_id')
            ->where('si.establishment_id', $establishmentId)
            ->where('si.is_perishable', true)
            ->where('si.track_lots', true)
            ->whereBetween('sll.expiry_date', [
                $today->copy()->subDays(7)->toDateString(),
                $today->copy()->addDays(30)->toDateString(),
            ])
            ->orderBy('sll.expiry_date')
            ->limit(50)
            ->select([
                'sll.stock_item_id',
                'si.sku',
                'si.name',
                'sm.warehouse_id',
                'sll.lot_reference',
                'sll.expiry_date',
                'sll.quantity_on_hand',
                DB::raw('(sll.expiry_date::date - CURRENT_DATE) AS days_remaining'),
            ])
            ->get();

        return response()->json([
            'data' => [
                'count_per_lot' => (int) ($lotRow->count_per_lot ?? 0),
                'count_expiring_7d' => (int) ($lotRow->count_expiring_7d ?? 0)
                    + (int) ($itemRow->count_expiring_7d ?? 0),
                'count_expiring_30d' => (int) ($lotRow->count_expiring_30d ?? 0)
                    + (int) ($itemRow->count_expiring_30d ?? 0),
                'count_expired' => (int) ($lotRow->count_expired ?? 0)
                    + (int) ($itemRow->count_expired ?? 0),
                'value_expired' => (float) ($lotRow->value_expired ?? 0)
                    + (float) ($itemRow->value_expired ?? 0),
                'lots' => $lots,
                'count_items_no_lot' => (int) ($itemRow->count_items ?? 0),
            ],
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $establishmentId = $request->query('establishment_id');
        $service = app(StockValuationService::class);
        $valuation = $service->valueEstablishment($establishmentId);

        $lowStockCount = StockItem::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_active', true)
            ->where('min_stock', '>', 0)
            ->whereHas('levels', function ($q) {
                $q->whereColumn('stock_levels.quantity_on_hand', '<=', 'stock_items.min_stock')
                    ->where('stock_levels.quantity_on_hand', '>', 0);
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
                'active_warehouses_count' => StockWarehouse::query()
                    ->where('establishment_id', $establishmentId)
                    ->where('is_active', true)
                    ->count(),
                'movements_today_count' => StockMovement::query()
                    ->where('establishment_id', $establishmentId)
                    ->whereDate('occurred_at', today())
                    ->count(),
            ],
            'meta' => [
                'request_id' => request()->headers->get('X-Request-Id', (string) \Illuminate\Support\Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    // ---- Settings (Lot G) ------------------------------------------------

    public function getSettings(Request $request): JsonResponse
    {
        $establishmentId = $request->query('establishment_id');
        if (! $establishmentId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'VALIDATION_FAILED', 'message' => 'establishment_id is required.']],
            ], 422);
        }
        $settings = EstablishmentInventorySettings::forEstablishment($establishmentId);
        return (new EstablishmentInventorySettingsResource($settings))->response();
    }

    public function updateSettings(UpdateInventorySettingsRequest $request): JsonResponse
    {
        $tenancy = app(\App\Support\Tenancy\Contracts\TenancyContext::class);
        $establishmentId = $tenancy->currentEstablishmentId();
        if (! $establishmentId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'NO_TENANT', 'message' => 'Aucun établissement actif.']],
            ], 422);
        }
        $this->authorizePolicy('manageWarehouse', $establishmentId);
        $settings = EstablishmentInventorySettings::forEstablishment($establishmentId);
        $settings->fill($request->validated());
        $settings->save();
        return (new EstablishmentInventorySettingsResource($settings->fresh()))->response();
    }

    // ---- Categories (Lot H) -----------------------------------------

    public function listCategories(Request $request): JsonResponse
    {
        $categories = StockItemCategory::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get();
        return response()->json([
            'data' => $categories->map(fn (StockItemCategory $c) => [
                'id' => $c->id,
                'establishment_id' => $c->establishment_id,
                'parent_id' => $c->parent_id,
                'code' => $c->code,
                'name' => $c->name,
                'kind' => $c->kind->value,
                'items_count' => $c->items()->count(),
            ])->all(),
        ]);
    }

    public function createCategory(Request $request, CreateStockItemCategoryAction $action): JsonResponse
    {
        $est = $request->query('establishment_id') ?? $request->input('establishment_id');
        $this->authorizePolicy('create', $est);
        $category = $action->execute(
            $est,
            $request->input('code'),
            $request->input('name'),
            \App\Domain\Inventory\Enums\StockItemKind::from($request->input('kind')),
            $request->input('parent_id'),
        );
        return response()->json(['data' => $category], 201);
    }

    public function updateCategory(Request $request, string $id): JsonResponse
    {
        $category = StockItemCategory::findOrFail($id);
        $this->authorizePolicy('update', $category->establishment_id);
        $category->update($request->only(['name', 'parent_id']));
        return response()->json(['data' => $category->fresh()]);
    }

    public function destroyCategory(string $id, DeleteStockItemCategoryAction $action): JsonResponse
    {
        $category = StockItemCategory::findOrFail($id);
        $this->authorizePolicy('delete', $category->establishment_id);
        $action->execute($id);
        return response()->json(['data' => ['deleted' => true]]);
    }
}