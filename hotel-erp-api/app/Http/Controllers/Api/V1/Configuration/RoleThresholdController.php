<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateRoleThresholdAction;
use App\Domain\Configuration\Actions\DeleteRoleThresholdAction;
use App\Domain\Configuration\Actions\Inputs\CreateRoleThresholdInput;
use App\Domain\Configuration\Actions\UpdateRoleThresholdAction;
use App\Domain\Configuration\Actions\Inputs\UpdateRoleThresholdInput;
use App\Domain\Configuration\Models\RoleThreshold;
use App\Http\Resources\Configuration\RoleThresholdResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @less-than-30-lines
 */
final class RoleThresholdController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = RoleThreshold::query()
            ->when($request->query('role_code'), fn ($q, $r) => $q->where('role_code', $r))
            ->when($request->query('permission'), fn ($q, $p) => $q->where('permission', $p))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        return RoleThresholdResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new RoleThresholdResource(RoleThreshold::findOrFail($id)))->response();
    }

    public function store(Request $request, CreateRoleThresholdAction $action): JsonResponse
    {
        Gate::authorize('createRoleThreshold', [RoleThreshold::class, $request->header('X-Establishment-Id')]);

        $input = CreateRoleThresholdInput::from($request->merge([
            'establishment_id' => $request->header('X-Establishment-Id'),
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new RoleThresholdResource($action->execute($input)))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id, UpdateRoleThresholdAction $action): JsonResponse
    {
        $threshold = RoleThreshold::findOrFail($id);
        Gate::authorize('updateRoleThreshold', $threshold);

        $input = UpdateRoleThresholdInput::from($request->merge([
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new RoleThresholdResource($action->execute($threshold, $input)))->response();
    }

    public function destroy(Request $request, string $id, DeleteRoleThresholdAction $action): JsonResponse
    {
        $threshold = RoleThreshold::findOrFail($id);
        Gate::authorize('deleteRoleThreshold', $threshold);

        $action->execute($threshold);

        return response()->json(null, 204);
    }
}
