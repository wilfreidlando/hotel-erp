<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pos;

use App\Domain\Pos\Actions\AddPosSaleLineAction;
use App\Domain\Pos\Actions\ApplyPosAdjustmentAction;
use App\Domain\Pos\Actions\CancelPosSaleAction;
use App\Domain\Pos\Actions\Inputs\AddPosLineInput;
use App\Domain\Pos\Actions\Inputs\ApplyPosAdjustmentInput;
use App\Domain\Pos\Actions\Inputs\OpenPosSaleInput;
use App\Domain\Pos\Actions\Inputs\SettlePosSaleInput;
use App\Domain\Pos\Actions\OpenPosSaleAction;
use App\Domain\Pos\Actions\SendPosLineToKitchenAction;
use App\Domain\Pos\Actions\SettlePosSaleAction;
use App\Domain\Pos\Actions\TransferPosSaleToFolioAction;
use App\Domain\Pos\Models\PosItem;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Pos\OpenPosSaleRequest;
use App\Http\Requests\Api\V1\Pos\AddPosLineRequest;
use App\Http\Requests\Api\V1\Pos\ApplyPosAdjustmentRequest;
use App\Http\Requests\Api\V1\Pos\SettlePosSaleRequest;
use App\Http\Resources\PosItemResource;
use App\Http\Resources\PosSaleResource;
use App\Http\Resources\PosTableResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    public function createTable(Request $request): JsonResponse
    {
        $table = PosTable::create($request->validated());
        return (new PosTableResource($table))->response()->setStatusCode(201);
    }

    public function updateTable(Request $request, string $id): JsonResponse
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

    public function createItem(Request $request): JsonResponse
    {
        $item = PosItem::create($request->validated());
        return (new PosItemResource($item))->response()->setStatusCode(201);
    }

    public function updateItem(Request $request, string $id): JsonResponse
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
}
