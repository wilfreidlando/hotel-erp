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
 *   Both store() and update() now use FormRequests. The validation
 *   rules overlap but FormRequests give us:
 *     - typed 422 errors via bootstrap/app.php mapping
 *     - strict ISO 4217 (size:3) for currency codes
 *     - decimal_places bounded [0..6]
 *     - symbol_position enum check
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

    public function update(UpdateCurrencyRequest $request, string $id, UpdateCurrencyAction $action): JsonResponse
    {
        $currency = Currency::findOrFail($id);
        Gate::authorize('updateCurrency', $currency);

        $input = UpdateCurrencyInput::from(array_merge(
            $request->validated(),
            [
                'actor_id' => $request->actorId() ?? '',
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