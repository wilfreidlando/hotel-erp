<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Services;

use App\Domain\Services\Actions\Inputs\DeclareMinibarConsumptionInput;
use App\Domain\Services\Actions\DeclareMinibarConsumptionAction;
use App\Domain\Services\Models\MinibarConsumption;
use App\Domain\Services\Models\MinibarInventoryItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Services\DeclareMinibarConsumptionRequest;
use App\Http\Resources\MinibarConsumptionResource;
use App\Http\Resources\MinibarInventoryItemResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MinibarController extends Controller
{
    public function listInventory(Request $request): JsonResponse
    {
        $items = MinibarInventoryItem::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('is_active', true)
            ->orderBy('product_name')
            ->cursorPaginate(200);
        return MinibarInventoryItemResource::collection($items)->response();
    }

    public function listConsumptions(Request $request): JsonResponse
    {
        $rows = MinibarConsumption::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('room_id'), fn ($q, $r) => $q->where('room_id', $r))
            ->orderByDesc('declared_at')
            ->cursorPaginate(50);
        return MinibarConsumptionResource::collection($rows->load('lines'))->response();
    }

    public function declareConsumption(
        DeclareMinibarConsumptionRequest $request,
        DeclareMinibarConsumptionAction $action,
    ): JsonResponse {
        $consumption = $action->execute(
            DeclareMinibarConsumptionInput::fromArray($request->validated()),
            $request->user()->getAuthIdentifier(),
        );
        return (new MinibarConsumptionResource($consumption->load('lines')))->response()->setStatusCode(201);
    }
}
