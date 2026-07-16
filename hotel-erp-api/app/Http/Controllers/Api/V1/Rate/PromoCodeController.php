<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Rate;

use App\Domain\Rate\Actions\CreatePromoCodeAction;
use App\Domain\Rate\Actions\Inputs\CreatePromoCodeInput;
use App\Domain\Rate\Models\PromoCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Rate\CreatePromoCodeRequest;
use App\Http\Resources\PromoCodeResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PromoCodeController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $codes = PromoCode::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('is_active'), fn ($q, $a) => $q->where('is_active', $a))
            ->orderByDesc('created_at')
            ->cursorPaginate(50);
        return PromoCodeResource::collection($codes)->response();
    }

    public function get(string $id): JsonResponse
    {
        return (new PromoCodeResource(PromoCode::findOrFail($id)))->response();
    }

    public function create(
        CreatePromoCodeRequest $request,
        CreatePromoCodeAction $action,
    ): JsonResponse {
        $code = $action->execute(CreatePromoCodeInput::fromArray($request->validated()));
        return (new PromoCodeResource($code))->response()->setStatusCode(201);
    }

    public function destroy(string $id): JsonResponse
    {
        PromoCode::findOrFail($id)->delete();
        return response()->json(null, 204);
    }
}
