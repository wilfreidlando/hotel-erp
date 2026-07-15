<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateCurrencyAction;
use App\Domain\Configuration\Actions\DeleteCurrencyAction;
use App\Domain\Configuration\Actions\Inputs\CreateCurrencyInput;
use App\Domain\Configuration\Actions\UpdateCurrencyAction;
use App\Domain\Configuration\Actions\Inputs\UpdateCurrencyInput;
use App\Domain\Configuration\Models\Currency;
use App\Http\Resources\Configuration\CurrencyResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @less-than-30-lines
 */
final class CurrencyController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = Currency::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('is_base'), fn ($q, $v) => $q->where('is_base', $v));

        return CurrencyResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new CurrencyResource(Currency::findOrFail($id)))->response();
    }

    public function store(Request $request, CreateCurrencyAction $action): JsonResponse
    {
        Gate::authorize('createCurrency', [Currency::class, $request->header('X-Establishment-Id')]);

        $input = CreateCurrencyInput::from($request->merge([
            'establishment_id' => $request->header('X-Establishment-Id'),
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new CurrencyResource($action->execute($input)))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id, UpdateCurrencyAction $action): JsonResponse
    {
        $currency = Currency::findOrFail($id);
        Gate::authorize('updateCurrency', $currency);

        $input = UpdateCurrencyInput::from($request->merge([
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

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
