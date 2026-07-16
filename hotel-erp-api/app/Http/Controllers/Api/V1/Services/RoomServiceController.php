<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Services;

use App\Domain\Services\Actions\CreateRoomServiceOrderAction;
use App\Domain\Services\Actions\Inputs\CreateRoomServiceOrderInput;
use App\Domain\Services\Models\RoomServiceItem;
use App\Domain\Services\Models\ServiceOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Services\CreateRoomServiceOrderRequest;
use App\Http\Resources\RoomServiceItemResource;
use App\Http\Resources\ServiceOrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class RoomServiceController extends Controller
{
    public function listItems(Request $request): JsonResponse
    {
        $items = RoomServiceItem::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('is_active', true)
            ->orderBy('section')->orderBy('name')
            ->cursorPaginate(100);
        return RoomServiceItemResource::collection($items)->response();
    }

    public function listOrders(Request $request): JsonResponse
    {
        $orders = ServiceOrder::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('source', ServiceOrder::SOURCE_ROOM_SERVICE)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_at')
            ->cursorPaginate(50);
        return ServiceOrderResource::collection($orders->load('lines'))->response();
    }

    public function createOrder(
        CreateRoomServiceOrderRequest $request,
        CreateRoomServiceOrderAction $action,
    ): JsonResponse {
        $order = $action->execute(
            CreateRoomServiceOrderInput::fromArray($request->validated()),
            $request->user()->getAuthIdentifier(),
        );
        return (new ServiceOrderResource($order->load('lines')))->response()->setStatusCode(201);
    }
}
