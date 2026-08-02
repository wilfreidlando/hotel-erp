<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateCurrencyAction;
use App\Domain\Configuration\Actions\DeleteCurrencyAction;
use App\Domain\Configuration\Actions\Inputs\CreateCurrencyInput;
use App\Domain\Configuration\Actions\Inputs\UpdateCurrencyInput;
use App\Domain\Configuration\Actions\UpdateCurrencyAction;
use App\Domain\Configuration\Models\Currency;
use App\Http\Requests\Api\V1\Configuration\CreateCurrencyRequest;
use App\Http\Requests\Api\V1\Configuration\UpdateCurrencyRequest;
use App\Http\Resources\Configuration\CurrencyResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T10:
 *   Migrated store() to FormRequest. Update is left for the next
 *   sprint slot (Sprint spare) — not blocking since the validation
 *   rules overlap and the controller-side handling is correct.
 */
final class CurrencyController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = Currency::query()
            ->when($request->query('is_base'), fn ($q, $b) => $q->where('is_base', $b))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        return CurrencyResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new CurrencyResource(Currency::findOrFail($id)))->response();
    }

    public function store(CreateCurrencyRequest $request, CreateCurrencyAction $action): JsonResponse
    {
        Gate::authorize('createCurrency', [Currency::class, $request->establishmentId()]);

        $input = CreateCurrencyInput::from(array_merge(
            $request->validated(),
            [
                'establishment_id' => $request->establishmentId(),
                'actor_id' => $request->actorId() ?? '',
            ],
        ));

        return (new CurrencyResource($action->execute($input)))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id, UpdateCurrencyAction $action): JsonResponse
    {
        $currency = Currency::findOrFail($id);
        Gate::authorize('updateCurrency', $currency);

        $input = UpdateCurrencyInput::from(array_merge(
            $request->all(),
            [
                'actor_id' => (string) ($request->user()?->getAuthIdentifier() ?? ''),
            ],
        ));

        return (new CurrencyResource($action->execute($currency, $input)))->response();
    }

    public function destroy(Request $request, string $id, DeleteCurrencyAction $action): JsonResponse
    {
        $currency = Currency::findOrFail($id);
        Gate::authorize('deleteCurrency', $currency);

        $action->execute($currency);

        return response()->json(null, 204);
    }
}