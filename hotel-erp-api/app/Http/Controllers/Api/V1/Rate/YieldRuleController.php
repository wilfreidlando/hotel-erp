<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Rate;

use App\Domain\Rate\Actions\CreateYieldRuleAction;
use App\Domain\Rate\Actions\Inputs\CreateYieldRuleInput;
use App\Domain\Rate\Models\YieldRule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Rate\CreateYieldRuleRequest;
use App\Http\Resources\YieldRuleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class YieldRuleController extends Controller
{
    public function list(Request $request): JsonResponse
    {
        $rules = YieldRule::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('is_active'), fn ($q, $a) => $q->where('is_active', $a))
            ->orderBy('priority')
            ->cursorPaginate(50);
        return YieldRuleResource::collection($rules)->response();
    }

    public function create(
        CreateYieldRuleRequest $request,
        CreateYieldRuleAction $action,
    ): JsonResponse {
        $rule = $action->execute(CreateYieldRuleInput::fromArray($request->validated()));
        return (new YieldRuleResource($rule))->response()->setStatusCode(201);
    }

    public function destroy(string $id): JsonResponse
    {
        YieldRule::findOrFail($id)->delete();
        return response()->json(null, 204);
    }
}
