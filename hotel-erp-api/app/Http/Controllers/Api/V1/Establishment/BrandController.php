<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\CreateBrandAction;
use App\Domain\Establishment\Actions\Inputs\CreateBrandInput;
use App\Domain\Establishment\Models\Brand;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Establishment\CreateBrandRequest;
use App\Http\Resources\Establishment\BrandResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;

/**
 * Brands API — commercial identity under a Group.
 */
final class BrandController extends Controller
{
public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Brand::class);

        // Le filtre `group_id` est désormais posé automatiquement par
        // GroupScope (BelongsToGroup) — ADR-0033. La query string
        // `group_id` est conservée uniquement comme filtre **intra-
        // groupe** pour les responsables multi-groupes (à venir),
        // jamais comme contournement du scope.
        $query = Brand::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->withCount('establishments')
            ->orderBy('name');

        return BrandResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        $brand = Brand::with('group')
            ->withCount('establishments')
            ->findOrFail($id);

        Gate::authorize('view', $brand);

        return (new BrandResource($brand))->response();
    }

    public function store(CreateBrandRequest $request, CreateBrandAction $action): JsonResponse
    {
        Gate::authorize('create', Brand::class);

        $input = CreateBrandInput::fromRequest($request);
        $brand = $action->execute($input);

        return (new BrandResource($brand))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $brand = Brand::findOrFail($id);
        Gate::authorize('update', $brand);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:128'],
            'code' => ['sometimes', 'nullable', 'string', 'max:32', 'alpha_dash'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'charter' => ['sometimes', 'nullable', 'array'],
            'status' => ['sometimes', 'string', 'in:active,paused,archived'],
        ]);

        $brand->update($data);

        return (new BrandResource($brand->refresh()))->response();
    }

    public function destroy(string $id): JsonResponse
    {
        $brand = Brand::findOrFail($id);
        Gate::authorize('delete', $brand);

        $brand->delete();

        return response()->json(null, 204);
    }
}
