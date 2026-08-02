<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateTaxAction;
use App\Domain\Configuration\Actions\DeleteTaxAction;
use App\Domain\Configuration\Actions\Inputs\CreateTaxInput;
use App\Domain\Configuration\Actions\UpdateTaxAction;
use App\Domain\Configuration\Actions\Inputs\UpdateTaxInput;
use App\Domain\Configuration\Models\Tax;
use App\Http\Requests\Api\V1\Configuration\CreateTaxRequest;
use App\Http\Requests\Api\V1\Configuration\UpdateTaxRequest;
use App\Http\Resources\Configuration\TaxResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T10:
 *   Migrated store() and update() to FormRequests (was using Request
 *   + merge() directly). The other endpoints (index/show/destroy)
 *   do not require FormRequest because they don't validate payload.
 *
 * @less-than-30-lines-per-method
 */
final class TaxController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = Tax::query()->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        return TaxResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new TaxResource(Tax::findOrFail($id)))->response();
    }

    public function store(CreateTaxRequest $request, CreateTaxAction $action): JsonResponse
    {
        Gate::authorize('createTax', [Tax::class, $request->establishmentId()]);

        $input = CreateTaxInput::from(array_merge(
            $request->validated(),
            [
                'establishment_id' => $request->establishmentId(),
                'actor_id' => $request->actorId() ?? '',
            ],
        ));

        return (new TaxResource($action->execute($input)))->response()->setStatusCode(201);
    }

    public function update(UpdateTaxRequest $request, string $id, UpdateTaxAction $action): JsonResponse
    {
        $tax = Tax::findOrFail($id);
        Gate::authorize('updateTax', $tax);

        $input = UpdateTaxInput::from(array_merge(
            $request->validated(),
            ['actor_id' => $request->actorId() ?? ''],
        ));

        return (new TaxResource($action->execute($tax, $input)))->response();
    }

    public function destroy(Request $request, string $id, DeleteTaxAction $action): JsonResponse
    {
        $tax = Tax::findOrFail($id);
        Gate::authorize('deleteTax', $tax);

        $action->execute($tax);

        return response()->json(null, 204);
    }
}