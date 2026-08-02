<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pos;

use App\Domain\Billing\Models\CashSession;
use App\Domain\Pos\Actions\AddPosSaleLineAction;
use App\Domain\Pos\Actions\ApplyPosAdjustmentAction;
use App\Domain\Pos\Actions\CancelPosSaleAction;
use App\Domain\Pos\Actions\Inputs\AddPosLineInput;
use App\Domain\Pos\Actions\Inputs\ApplyPosAdjustmentInput;
use App\Domain\Pos\Actions\Inputs\OpenPosSaleInput;
use App\Domain\Pos\Actions\Inputs\SettlePosSaleInput;
use App\Domain\Pos\Actions\Inputs\SplitPosSaleInput;
use App\Domain\Pos\Actions\MergePosSalesAction;
use App\Domain\Pos\Actions\OpenPosSaleAction;
use App\Domain\Pos\Actions\SendPosLineToKitchenAction;
use App\Domain\Pos\Actions\SettlePosSaleAction;
use App\Domain\Pos\Actions\SplitPosSaleAction;
use App\Domain\Pos\Actions\TransferPosSaleTableAction;
use App\Domain\Pos\Actions\TransferPosSaleToFolioAction;
use App\Domain\Pos\Models\PosItem;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Pos\AddPosLineRequest;
use App\Http\Requests\Api\V1\Pos\ApplyPosAdjustmentRequest;
use App\Http\Requests\Api\V1\Pos\CreatePosItemRequest;
use App\Http\Requests\Api\V1\Pos\CreatePosTableRequest;
use App\Http\Requests\Api\V1\Pos\OpenPosSaleRequest;
use App\Http\Requests\Api\V1\Pos\SettlePosSaleRequest;
use App\Http\Requests\Api\V1\Pos\UpdatePosItemRequest;
use App\Http\Requests\Api\V1\Pos\UpdatePosTableRequest;
use App\Http\Resources\PosItemResource;
use App\Http\Resources\PosSaleResource;
use App\Http\Resources\PosTableResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Module 19 — POS (Restaurant / Bar) API.
 *
 * Multivente-first design. Every endpoint is ≤ 5 lines in the body:
 * build Input DTO → call Action → return Resource.
 */
final class PosController extends Controller
{
    // ---- Floor plan / tables ------------------------------------------------

    public function listTables(Request $request): JsonResponse
    {
        $tables = PosTable::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->orderBy('section')->orderBy('number')
            ->cursorPaginate(100);
        return PosTableResource::collection($tables)->response();
    }

    public function createTable(CreatePosTableRequest $request): JsonResponse
    {
        $table = PosTable::create($request->validated());
        return (new PosTableResource($table))->response()->setStatusCode(201);
    }

    public function updateTable(UpdatePosTableRequest $request, string $id): JsonResponse
    {
        $table = PosTable::findOrFail($id);
        $table->update($request->validated());
        return (new PosTableResource($table->fresh()))->response();
    }

    // ---- Catalog ------------------------------------------------------------

    public function listItems(Request $request): JsonResponse
    {
        $items = PosItem::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('is_active', true)
            ->orderBy('station')->orderBy('name')
            ->cursorPaginate(200);
        return PosItemResource::collection($items)->response();
    }

    public function createItem(CreatePosItemRequest $request): JsonResponse
    {
        $item = PosItem::create($request->validated());
        return (new PosItemResource($item))->response()->setStatusCode(201);
    }

    public function updateItem(UpdatePosItemRequest $request, string $id): JsonResponse
    {
        $item = PosItem::findOrFail($id);
        $item->update($request->validated());
        return (new PosItemResource($item->fresh()))->response();
    }

    // ---- Sales (multivente) -------------------------------------------------

    public function openSale(OpenPosSaleRequest $request, OpenPosSaleAction $action): JsonResponse
    {
        $sale = $action->execute(OpenPosSaleInput::fromArray($request->validated()), $request->user()->getAuthIdentifier());
        return (new PosSaleResource($sale))->response()->setStatusCode(201);
    }

    public function getSale(string $id): JsonResponse
    {
        $sale = PosSale::with('lines', 'adjustments')->findOrFail($id);
        return (new PosSaleResource($sale))->response();
    }

    public function addLine(AddPosLineRequest $request, AddPosSaleLineAction $action, string $saleId): JsonResponse
    {
        $data = array_merge($request->validated(), ['sale_id' => $saleId]);
        $line = $action->execute(AddPosLineInput::fromArray($data));
        return (new PosSaleResource(PosSale::with('lines', 'adjustments')->findOrFail($saleId)->fresh()))->response();
    }

    public function sendLineToKitchen(string $saleId, string $lineId, SendPosLineToKitchenAction $action): JsonResponse
    {
        $line = $action->execute($lineId, request()->user()->getAuthIdentifier());
        return (new PosSaleResource(PosSale::with('lines', 'adjustments')->findOrFail($saleId)->fresh()))->response();
    }

    public function voidLine(string $saleId, string $lineId, Request $request): JsonResponse
    {
        $line = PosSaleLine::findOrFail($lineId);
        $line->transitionTo(
            PosSaleLine::STATUS_VOIDED,
            $request->user()->getAuthIdentifier(),
            $request->input('reason', 'unspecified'),
        );
        return (new PosSaleResource(PosSale::with('lines', 'adjustments')->findOrFail($saleId)->fresh()))->response();
    }

    /**
     * Sprint A3 — HOTFIX-CHECKLIST.md#c3.3.
     * Mark a line as SERVED. Complementary to `bumpKitchenLine`
     * (`/pos/kitchen/tickets/{lineId}/bump`) which advances one step
     * at a time; this endpoint jumps a `ready` line directly to
     * `served` when the server confirms hand-off to the guest.
     */
    public function markLineServed(string $saleId, string $lineId, Request $request): JsonResponse
    {
        $line = PosSaleLine::findOrFail($lineId);
        $line->transitionTo(
            PosSaleLine::STATUS_SERVED,
            $request->user()->getAuthIdentifier(),
            $request->input('reason'),
        );
        return (new PosSaleResource(PosSale::with('lines', 'adjustments')->findOrFail($saleId)->fresh()))->response();
    }

    public function applyAdjustment(ApplyPosAdjustmentRequest $request, ApplyPosAdjustmentAction $action, string $saleId): JsonResponse
    {
        $data = array_merge($request->validated(), ['sale_id' => $saleId]);
        $action->execute(ApplyPosAdjustmentInput::fromArray($data));
        return (new PosSaleResource(PosSale::with('lines', 'adjustments')->findOrFail($saleId)->fresh()))->response();
    }

    public function settle(SettlePosSaleRequest $request, SettlePosSaleAction $action, string $saleId): JsonResponse
    {
        $data = array_merge(['sale_id' => $saleId], $request->validated());
        $sale = $action->execute(SettlePosSaleInput::fromArray($data), $request->user()->getAuthIdentifier());
        return (new PosSaleResource($sale))->response();
    }

    public function transferToFolio(string $saleId, Request $request, TransferPosSaleToFolioAction $action): JsonResponse
    {
        $sale = $action->execute($saleId, $request->input('folio_id'), $request->user()->getAuthIdentifier());
        return (new PosSaleResource($sale))->response();
    }

    public function cancel(string $saleId, Request $request, CancelPosSaleAction $action): JsonResponse
    {
        $sale = $action->execute($saleId, $request->input('reason', 'cancelled'), $request->user()->getAuthIdentifier());
        return (new PosSaleResource($sale))->response();
    }

    // ---- PR8 enhancements: split-bill, transfer-table, merge, KDS, cash session ----

    public function listSales(Request $request): JsonResponse
    {
        $sales = PosSale::with('lines', 'adjustments')
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('table_id'), fn ($q, $t) => $q->where('table_id', $t))
            ->when($request->query('server_user_id'), fn ($q, $u) => $q->where('server_user_id', $u))
            ->orderByDesc('opened_at')
            ->cursorPaginate(50);
        return PosSaleResource::collection($sales)->response();
    }

    public function splitSale(string $id, Request $request, SplitPosSaleAction $action): JsonResponse
    {
        $input = SplitPosSaleInput::fromArray(array_merge(
            ['sale_id' => $id],
            $request->validate([
                'splits' => ['required', 'array', 'min:1'],
                'splits.*.line_ids' => ['required', 'array', 'min:1'],
                'splits.*.line_ids.*' => ['string', 'uuid'],
                'splits.*.target_server_user_id' => ['nullable', 'uuid'],
                'splits.*.target_table_id' => ['nullable', 'uuid'],
                'reason' => ['nullable', 'string', 'max:255'],
            ]),
        ));
        $result = $action->execute($input, $request->user()->getAuthIdentifier());

        return response()->json([
            'data' => [
                'parent' => new PosSaleResource($result['parent']),
                'sub_sales' => PosSaleResource::collection(collect($result['sub_sales']))->resolve(),
            ],
            'meta' => [
                'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    public function transferTable(string $id, Request $request, TransferPosSaleTableAction $action): JsonResponse
    {
        $sale = $action->execute(
            $id,
            $request->input('target_table_id'),
            $request->user()->getAuthIdentifier(),
        );
        return (new PosSaleResource($sale))->response();
    }

    public function mergeSales(string $targetSaleId, string $pivotSaleId, Request $request, MergePosSalesAction $action): JsonResponse
    {
        $sale = $action->execute($targetSaleId, $pivotSaleId, $request->user()->getAuthIdentifier());
        return (new PosSaleResource($sale))->response();
    }

    // ---- KDS (Kitchen Display System) ----

    public function listKitchenTickets(Request $request): JsonResponse
    {
        $station = $request->query('station');
        $lines = PosSaleLine::query()
            ->whereHas('sale', function ($q) use ($request) {
                $q->where('establishment_id', $request->query('establishment_id'))
                    ->whereIn('status', [PosSale::STATUS_OPEN]);
            })
            ->whereIn('status', [
                PosSaleLine::STATUS_SENT,
                PosSaleLine::STATUS_IN_PREP,
                PosSaleLine::STATUS_READY,
            ])
            ->when($station, fn ($q, $s) => $q->where('station', $s))
            ->with('sale')
            ->orderBy('sent_at')
            ->cursorPaginate(50);

        return response()->json([
            'data' => $lines->getCollection()->map(fn (PosSaleLine $l) => [
                'id' => $l->id,
                'sale_id' => $l->sale_id,
                'sale_number' => $l->sale?->number,
                'table_number' => $l->sale?->table?->number,
                'station' => $l->station,
                'item_name' => $l->item_name,
                'quantity' => (string) $l->quantity,
                'modifiers' => $l->modifiers,
                'notes' => $l->notes,
                'status' => $l->status,
                'sent_at' => $l->sent_at?->toIso8601String(),
                'prepared_at' => $l->prepared_at?->toIso8601String(),
                'served_at' => $l->served_at?->toIso8601String(),
                'age_seconds' => $l->sent_at ? now()->diffInSeconds($l->sent_at) : 0,
            ])->all(),
            'meta' => [
                'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    public function bumpKitchenLine(string $lineId, Request $request): JsonResponse
    {
        // M8 — KDS bump is reserved to kitchen / bar / manager roles.
        // Any other user (e.g. a server who should not "complete"
        // their own dishes) is rejected.
        $user = $request->user();
        $allowed = false;
        foreach (['admin', 'manager', 'kitchen', 'bar', 'kds'] as $slug) {
            if ($user->hasRoleOnEstablishment($slug, $request->header('X-Establishment-Id') ?? '')) {
                $allowed = true;
                break;
            }
        }
        if (! $allowed) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'KDS_BUMP_FORBIDDEN',
                    'message' => 'Only kitchen or bar staff can bump kitchen tickets.',
                ]],
                'meta' => [
                    'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                    'server_time' => now()->toIso8601String(),
                ],
            ], 403);
        }

        $line = PosSaleLine::findOrFail($lineId);
        $next = match ($line->status) {
            PosSaleLine::STATUS_SENT => PosSaleLine::STATUS_IN_PREP,
            PosSaleLine::STATUS_IN_PREP => PosSaleLine::STATUS_READY,
            PosSaleLine::STATUS_READY => PosSaleLine::STATUS_SERVED,
            default => null,
        };
        if ($next === null) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'INVALID_LINE_TRANSITION',
                    'message' => "Line is in status {$line->status} — cannot bump.",
                ]],
                'meta' => [
                    'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                    'server_time' => now()->toIso8601String(),
                ],
            ], 409);
        }
        $line->transitionTo($next, $request->user()->getAuthIdentifier());
        return response()->json([
            'data' => [
                'id' => $line->id,
                'status' => $line->status,
            ],
            'meta' => [
                'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    // ---- Cash session (Z/X report) ----

    public function currentCashSession(Request $request): JsonResponse
    {
        $session = CashSession::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('status', CashSession::STATUS_OPEN)
            ->first();
        return response()->json([
            'data' => $session,
            'meta' => [
                'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    public function openCashSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'establishment_id' => ['required', 'uuid'],
            'opening_float' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $existing = CashSession::query()
            ->where('establishment_id', $data['establishment_id'])
            ->where('status', CashSession::STATUS_OPEN)
            ->first();
        if ($existing) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'CASH_SESSION_ALREADY_OPEN',
                    'message' => 'A cash session is already open. Close it first.',
                ]],
                'meta' => [
                    'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                    'server_time' => now()->toIso8601String(),
                ],
            ], 409);
        }
        $session = CashSession::create([
            'establishment_id' => $data['establishment_id'],
            'opened_by_user_id' => $request->user()->getAuthIdentifier(),
            'opened_at' => now(),
            'opening_float' => $data['opening_float'],
            'status' => CashSession::STATUS_OPEN,
            'notes' => $data['notes'] ?? null,
        ]);
        return response()->json([
            'data' => $session,
            'meta' => [
                'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ], 201);
    }

    public function closeCashSession(string $id, Request $request): JsonResponse
    {
        $data = $request->validate([
            'closing_actual' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $session = CashSession::findOrFail($id);
        if (! $session->isOpen()) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'CASH_SESSION_ALREADY_CLOSED',
                    'message' => 'Cash session is already closed.',
                ]],
                'meta' => [
                    'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                    'server_time' => now()->toIso8601String(),
                ],
            ], 409);
        }

        // Compute theoretical balance = opening_float + sum of cash payments
        $cashPaid = (float) \App\Domain\Billing\Models\Payment::query()
            ->where('establishment_id', $session->establishment_id)
            ->where('method', 'CASH')
            ->whereDate('created_at', $session->opened_at->toDateString())
            ->sum('amount');
        $theoretical = (float) $session->opening_float + $cashPaid;
        $actual = (float) $data['closing_actual'];
        $discrepancy = round($actual - $theoretical, 2);

        $session->update([
            'closing_actual' => $actual,
            'closing_theoretical' => $theoretical,
            'discrepancy' => $discrepancy,
            'status' => CashSession::STATUS_CLOSED,
            'closed_by_user_id' => $request->user()->getAuthIdentifier(),
            'closed_at' => now(),
            'notes' => $data['notes'] ?? $session->notes,
        ]);

        return response()->json([
            'data' => $session,
            'meta' => [
                'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    public function zReport(string $id, Request $request): JsonResponse
    {
        $session = CashSession::findOrFail($id);
        $sales = PosSale::query()
            ->where('establishment_id', $session->establishment_id)
            ->where('status', PosSale::STATUS_PAID)
            ->whereBetween('closed_at', [$session->opened_at, $session->closed_at ?? now()])
            ->get();
        $byChannel = $sales->groupBy('channel')->map(fn ($g, $k) => [
            'channel' => $k,
            'count' => $g->count(),
            'total' => (float) $g->sum('total'),
        ])->values();
        $byServer = $sales->groupBy('server_user_id')->map(fn ($g, $k) => [
            'server_user_id' => $k,
            'count' => $g->count(),
            'total' => (float) $g->sum('total'),
        ])->values();

        return response()->json([
            'data' => [
                'session' => $session,
                'sales_count' => $sales->count(),
                'sales_total' => (float) $sales->sum('total'),
                'sales_by_channel' => $byChannel,
                'sales_by_server' => $byServer,
                'cash_payments_total' => (float) \App\Domain\Billing\Models\Payment::query()
                    ->where('establishment_id', $session->establishment_id)
                    ->where('method', 'CASH')
                    ->whereBetween('created_at', [$session->opened_at, $session->closed_at ?? now()])
                    ->sum('amount'),
            ],
            'meta' => [
                'request_id' => $request->headers->get('X-Request-Id', (string) Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }
}
