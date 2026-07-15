<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Subscription;

use App\Domain\Subscription\Actions\CreatePlanAction;
use App\Domain\Subscription\Actions\Inputs\CreatePlanInput;
use App\Domain\Subscription\Models\Plan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Subscription\CreatePlanRequest;
use App\Http\Resources\Subscription\PlanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SaaS plan catalog management.
 *
 * Vol.1 §Module 7: only the SaaS super admin can CRUD plans.
 */
final class PlanController extends Controller
{
    /**
     * GET /api/v1/subscription/plans
     */
    public function index(Request $request): JsonResponse
    {
        $plans = Plan::query()
            ->where('status', Plan::STATUS_ACTIVE)
            ->orderBy('price')
            ->get();

        return PlanResource::collection($plans)->response();
    }

    /**
     * POST /api/v1/subscription/plans
     */
    public function store(CreatePlanRequest $request, CreatePlanAction $action): JsonResponse
    {
        $input = CreatePlanInput::fromRequest($request);
        $plan = $action->execute($input);

        return (new PlanResource($plan))->response()->setStatusCode(201);
    }

    /**
     * GET /api/v1/subscription/plans/{id}
     */
    public function show(string $id): JsonResponse
    {
        $plan = Plan::findOrFail($id);
        return (new PlanResource($plan))->response();
    }
}
