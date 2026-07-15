<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateRatePeriodAction;
use App\Domain\Configuration\Actions\DeleteRatePeriodAction;
use App\Domain\Configuration\Actions\Inputs\CreateRatePeriodInput;
use App\Domain\Configuration\Actions\UpdateRatePeriodAction;
use App\Domain\Configuration\Actions\Inputs\UpdateRatePeriodInput;
use App\Domain\Configuration\Models\RatePeriod;
use App\Http\Resources\Configuration\RatePeriodResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @less-than-30-lines
 */
final class RatePeriodController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = RatePeriod::query()
            ->when($request->query('season'), fn ($q, $s) => $q->where('season', $s))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        return RatePeriodResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new RatePeriodResource(RatePeriod::findOrFail($id)))->response();
    }

    public function store(Request $request, CreateRatePeriodAction $action): JsonResponse
    {
        Gate::authorize('createRatePeriod', [RatePeriod::class, $request->header('X-Establishment-Id')]);

        $input = CreateRatePeriodInput::from($request->merge([
            'establishment_id' => $request->header('X-Establishment-Id'),
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new RatePeriodResource($action->execute($input)))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id, UpdateRatePeriodAction $action): JsonResponse
    {
        $ratePeriod = RatePeriod::findOrFail($id);
        Gate::authorize('updateRatePeriod', $ratePeriod);

        $input = UpdateRatePeriodInput::from($request->merge([
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new RatePeriodResource($action->execute($ratePeriod, $input)))->response();
    }

    public function destroy(Request $request, string $id, DeleteRatePeriodAction $action): JsonResponse
    {
        $ratePeriod = RatePeriod::findOrFail($id);
        Gate::authorize('deleteRatePeriod', $ratePeriod);

        $action->execute($ratePeriod);

        return response()->json(null, 204);
    }
}
