<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Subscription;

use App\Domain\Subscription\Actions\CreatePlanAction;
use App\Domain\Subscription\Actions\DeletePlanAction;
use App\Domain\Subscription\Actions\Inputs\CreatePlanInput;
use App\Domain\Subscription\Actions\Inputs\UpdatePlanInput;
use App\Domain\Subscription\Actions\UpdatePlanAction;
use App\Domain\Subscription\Models\Plan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Subscription\CreatePlanRequest;
use App\Http\Requests\Api\V1\Subscription\UpdatePlanRequest;
use App\Http\Resources\Subscription\PlanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SaaS plan catalog management.
 *
 * Vol.1 §Module 7: only the SaaS super admin can CRUD plans.
 * `CreatePlanRequest` and `UpdatePlanRequest` both authorize on
 * `is_platform_admin` so the endpoints are defended twice (gate +
 * FormRequest).
 */
final class PlanController extends Controller
{
    /**
     * GET /api/v1/subscription/plans
     *
     * Public catalog — returns ONLY plans that are both active
     * and `is_public = true` (i.e. plans visible on the marketing
     * site and selectable from the self-service signup wizard).
     *
     * Private plans (custom enterprise deals, negotiated
     * contracts, internal SKUs) are NEVER returned here. They
     * live exclusively on `/api/v1/platform/plans` (admin only)
     * and are assigned to a tenant by the vendor team via the
     * support flow.
     */
    public function index(Request $request): JsonResponse
    {
        $plans = Plan::query()
            ->where('status', Plan::STATUS_ACTIVE)
            ->where('is_public', true)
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

    /**
     * PATCH /api/v1/subscription/plans/{id}
     */
    public function update(
        UpdatePlanRequest $request,
        string $id,
        UpdatePlanAction $action,
    ): JsonResponse {
        $input = UpdatePlanInput::fromRequest($id, $request);
        $plan = $action->execute($input);

        return (new PlanResource($plan))->response();
    }

    /**
     * DELETE /api/v1/subscription/plans/{id}
     * Refused (409) if any active subscription still references the
     * plan — see {@see DeletePlanAction}.
     */
    public function destroy(string $id, Request $request, DeletePlanAction $action): JsonResponse
    {
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $action->execute($id, $actorId);

        return response()->json(null, 204);
    }
}
