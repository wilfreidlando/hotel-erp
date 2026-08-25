<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Rate;

use App\Domain\Rate\Actions\ArchiveRatePlanAction;
use App\Domain\Rate\Actions\AttachRoomCategoriesAction;
use App\Domain\Rate\Actions\CalculateRateAction;
use App\Domain\Rate\Actions\CreateRatePlanAction;
use App\Domain\Rate\Actions\DeleteRatePlanAction;
use App\Domain\Rate\Actions\GetRatePlansAction;
use App\Domain\Rate\Actions\PublishRatePlanAction;
use App\Domain\Rate\Actions\RestoreRatePlanToDraftAction;
use App\Domain\Rate\Actions\Inputs\AttachRoomCategoriesInput;
use App\Domain\Rate\Actions\Inputs\CalculateRateInput;
use App\Domain\Rate\Actions\Inputs\CreateRatePlanInput;
use App\Domain\Rate\Actions\Inputs\SetDailyRateInput;
use App\Domain\Rate\Actions\Inputs\UpdateRatePlanInput;
use App\Domain\Rate\Actions\SetDailyRateAction;
use App\Domain\Rate\Actions\UpdateRatePlanAction;
use App\Domain\Rate\Models\RatePlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Rate\AttachRoomCategoriesRequest;
use App\Http\Requests\Api\V1\Rate\CalculateRateRequest;
use App\Http\Requests\Api\V1\Rate\CreateRatePlanRequest;
use App\Http\Requests\Api\V1\Rate\SetDailyRateRequest;
use App\Http\Requests\Api\V1\Rate\UpdateRatePlanRequest;
use App\Http\Resources\DailyRateResource;
use App\Http\Resources\RatePlanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Module 8 — Rate-plan HTTP endpoints.
 *
 * Thin controller. All business logic lives in
 * `App\Domain\Rate\Actions\*`. The controller body of each method
 * is intentionally ≤ 5 lines: build the input DTO, call the
 * action, wrap the result in a resource.
 */
final class RatePlanController extends Controller
{
    public function index(Request $request, GetRatePlansAction $action): JsonResponse
    {
        $isActive = $request->query('is_active');
        $type = $request->query('type');
        $status = $request->query('status');
        $perPage = (int) $request->query('per_page', 20);

        $isActiveFilter = $isActive === null ? null : filter_var($isActive, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        $paginator = $action->execute(
            isActive: $isActiveFilter,
            type: $type !== null ? (string) $type : null,
            perPage: $perPage,
            status: $status !== null ? (string) $status : null,
        );

        return RatePlanResource::collection($paginator)->response();
    }

    public function show(string $id): JsonResponse
    {
        $plan = RatePlan::with(['roomCategories'])->withCount('dailyRates')->findOrFail($id);

        return (new RatePlanResource($plan))->response();
    }

    public function store(CreateRatePlanRequest $request, CreateRatePlanAction $action): JsonResponse
    {
        $input = CreateRatePlanInput::fromRequest($request);
        $plan = $action->execute($input);

        return (new RatePlanResource($plan->load(['roomCategories'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateRatePlanRequest $request,
        string $id,
        UpdateRatePlanAction $action,
    ): JsonResponse {
        $plan = RatePlan::findOrFail($id);
        $input = UpdateRatePlanInput::fromRequest($request);
        $updated = $action->execute($plan, $input);

        return (new RatePlanResource($updated->load(['roomCategories'])))->response();
    }

    public function destroy(
        Request $request,
        string $id,
        DeleteRatePlanAction $action,
    ): JsonResponse {
        $plan = RatePlan::findOrFail($id);
        $action->execute($plan, (string) $request->user()?->getAuthIdentifier());

        return response()->json(null, 204);
    }

    public function publish(
        Request $request,
        string $id,
        PublishRatePlanAction $action,
    ): JsonResponse {
        $plan = RatePlan::findOrFail($id);
        $updated = $action->execute($plan, (string) $request->user()?->getAuthIdentifier());

        return (new RatePlanResource($updated))->response();
    }

    public function archive(
        Request $request,
        string $id,
        ArchiveRatePlanAction $action,
    ): JsonResponse {
        $plan = RatePlan::findOrFail($id);
        $updated = $action->execute($plan, (string) $request->user()?->getAuthIdentifier());

        return (new RatePlanResource($updated))->response();
    }

    /**
     * Chantier 30 — seul chemin retour pour un tarif archivé
     * (archivé → brouillon). Republier repasse ensuite par `publish()`
     * ci-dessus, qui revérifie les politiques obligatoires.
     */
    public function restore(
        Request $request,
        string $id,
        RestoreRatePlanToDraftAction $action,
    ): JsonResponse {
        $plan = RatePlan::findOrFail($id);
        $updated = $action->execute($plan, (string) $request->user()?->getAuthIdentifier());

        return (new RatePlanResource($updated))->response();
    }

    public function attachRoomCategories(
        AttachRoomCategoriesRequest $request,
        string $id,
        AttachRoomCategoriesAction $action,
    ): JsonResponse {
        $plan = RatePlan::findOrFail($id);
        $input = AttachRoomCategoriesInput::fromRequest($request);
        $updated = $action->execute($plan, $input);

        return (new RatePlanResource($updated))->response();
    }

    public function setDailyRate(
        SetDailyRateRequest $request,
        string $id,
        SetDailyRateAction $action,
    ): JsonResponse {
        $request->merge(['rate_plan_id' => $id]);
        $input = SetDailyRateInput::fromRequest($request);
        $dailyRate = $action->execute($input);

        return (new DailyRateResource($dailyRate))
            ->response()
            ->setStatusCode(201);
    }

    public function calculate(
        CalculateRateRequest $request,
        string $id,
        CalculateRateAction $action,
    ): JsonResponse {
        $input = CalculateRateInput::fromRequest($id, $request);
        $rows = $action->execute($input);

        return response()->json([
            'data' => $rows,
            'meta' => [
                'rate_plan_id' => $input->rate_plan_id,
                'room_category_id' => $input->room_category_id,
                'arrival_date' => $input->arrival_date->format('Y-m-d'),
                'departure_date' => $input->departure_date->format('Y-m-d'),
                'nights' => count($rows),
            ],
        ]);
    }
}
