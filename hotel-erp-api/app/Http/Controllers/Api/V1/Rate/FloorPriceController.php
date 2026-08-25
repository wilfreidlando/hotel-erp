<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Rate;

use App\Domain\Rate\Actions\CreateFloorPriceAction;
use App\Domain\Rate\Actions\Inputs\CreateFloorPriceInput;
use App\Domain\Rate\Models\FloorPrice;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Rate\CreateFloorPriceRequest;
use App\Http\Resources\FloorPriceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class FloorPriceController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $floors = FloorPrice::query()
            ->when($request->query('room_category_id'), fn ($q, $id) => $q->where('room_category_id', $id))
            ->orderBy('room_category_id')
            ->cursorPaginate(50);
        return FloorPriceResource::collection($floors)->response();
    }

    public function create(
        CreateFloorPriceRequest $request,
        CreateFloorPriceAction $action,
    ): JsonResponse {
        $floor = $action->execute(CreateFloorPriceInput::fromArray($request->validated()));
        return (new FloorPriceResource($floor))->response()->setStatusCode(201);
    }

    public function destroy(string $id): JsonResponse
    {
        FloorPrice::findOrFail($id)->delete();
        return response()->json(null, 204);
    }
}
