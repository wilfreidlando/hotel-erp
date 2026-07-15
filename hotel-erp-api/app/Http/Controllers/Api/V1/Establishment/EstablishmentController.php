<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\CreateEstablishmentAction;
use App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput;
use App\Domain\Establishment\Actions\Inputs\UpdateEstablishmentInput;
use App\Domain\Establishment\Actions\UpdateEstablishmentAction;
use App\Domain\Establishment\Models\Establishment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateEstablishmentRequest;
use App\Http\Requests\Api\V1\Establishment\UpdateEstablishmentRequest;
use App\Http\Resources\EstablishmentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;

/**
 * Establishments API — Module 1 CRUD.
 *
 * Thin wrappers. All business logic delegated to the Actions.
 * Pattern: FormRequest → DTO → Action → Resource.
 */
final class EstablishmentController extends Controller
{
public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Establishment::class);

        $query = Establishment::query()
            ->with(['brand', 'group'])
            ->when($request->query('group_id'), fn ($q, $gid) => $q->where('group_id', $gid))
            ->when($request->query('brand_id'), fn ($q, $bid) => $q->where('brand_id', $bid))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('country_code'), fn ($q, $c) => $q->where('country_code', $c))
            ->orderBy('name');

        return EstablishmentResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        $establishment = Establishment::with(['brand', 'group', 'departments'])
            ->withCount(['departments', 'terminals', 'members'])
            ->findOrFail($id);

        Gate::authorize('view', $establishment);

        return (new EstablishmentResource($establishment))->response();
    }

    public function store(CreateEstablishmentRequest $request, CreateEstablishmentAction $action): JsonResponse
    {
        Gate::authorize('create', Establishment::class);

        $input = CreateEstablishmentInput::fromRequest($request);
        $establishment = $action->execute($input);

        return (new EstablishmentResource($establishment))->response()->setStatusCode(201);
    }

    public function update(UpdateEstablishmentRequest $request, string $id, UpdateEstablishmentAction $action): JsonResponse
    {
        $establishment = Establishment::findOrFail($id);

        Gate::authorize('update', $establishment);

        $input = UpdateEstablishmentInput::fromRequest($request);
        $updated = $action->execute($establishment, $input);

        return (new EstablishmentResource($updated))->response();
    }

    public function destroy(string $id): JsonResponse
    {
        $establishment = Establishment::findOrFail($id);

        Gate::authorize('delete', $establishment);

        $establishment->delete();

        return response()->json(null, 204);
    }
}
