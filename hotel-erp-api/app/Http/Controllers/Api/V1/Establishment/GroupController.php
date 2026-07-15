<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\CreateGroupAction;
use App\Domain\Establishment\Actions\Inputs\CreateGroupInput;
use App\Domain\Establishment\Models\Group;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Establishment\CreateGroupRequest;
use App\Http\Resources\Establishment\GroupResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;

/**
 * Groups API — top of the multi-tenant hierarchy.
 *
 * Thin controller: all logic in `CreateGroupAction`. Only platform
 * admins (GroupPolicy) can list, view, create, update, or delete
 * groups.
 */
final class GroupController extends Controller
{
public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Group::class);

        $query = Group::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->withCount(['brands', 'establishments'])
            ->orderBy('name');

        return GroupResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        $group = Group::with(['brands', 'establishments'])
            ->withCount(['brands', 'establishments'])
            ->findOrFail($id);

        Gate::authorize('view', $group);

        return (new GroupResource($group))->response();
    }

    public function store(CreateGroupRequest $request, CreateGroupAction $action): JsonResponse
    {
        Gate::authorize('create', Group::class);

        $input = CreateGroupInput::fromRequest($request);
        $group = $action->execute($input);

        return (new GroupResource($group))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $group = Group::findOrFail($id);
        Gate::authorize('update', $group);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:128'],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:128'],
            'tax_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'country_code' => ['sometimes', 'nullable', 'string', 'size:2'],
            'status' => ['sometimes', 'string', 'in:active,paused,archived'],
            'settings' => ['sometimes', 'nullable', 'array'],
        ]);

        $group->update($data);

        return (new GroupResource($group->refresh()))->response();
    }

    public function destroy(string $id): JsonResponse
    {
        $group = Group::findOrFail($id);
        Gate::authorize('delete', $group);

        $group->delete();

        return response()->json(null, 204);
    }
}
