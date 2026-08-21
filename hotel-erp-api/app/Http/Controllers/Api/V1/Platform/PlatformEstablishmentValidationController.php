<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Establishment\Actions\RejectEstablishmentAction;
use App\Domain\Establishment\Actions\ValidateEstablishmentAction;
use App\Domain\Establishment\Models\Establishment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Platform\RejectEstablishmentValidationRequest;
use App\Http\Resources\Platform\PlatformEstablishmentDetailResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SA-É2 (SA-10, SA-11) — file de validation des établissements créés
 * au-delà du premier d'un groupe. Guardé par
 * {@see \App\Http\Middleware\EnsurePlatformAdmin} (liste) et
 * `vendor:super_admin` (décision — SA-11 : « relève du Super
 * administrateur »).
 */
final class PlatformEstablishmentValidationController extends Controller
{
    /**
     * GET /api/v1/platform/establishments/pending-validation
     */
    public function index(Request $request): JsonResponse
    {
        $query = Establishment::query()
            ->with('group')
            ->where('status', Establishment::STATUS_PENDING_VALIDATION)
            ->orderBy('created_at');

        return PlatformEstablishmentDetailResource::collection($query->cursorPaginate(50))->response();
    }

    /**
     * POST /api/v1/platform/establishments/{id}/validate
     */
    public function validateEstablishment(Request $request, string $id, ValidateEstablishmentAction $action): JsonResponse
    {
        $establishment = Establishment::query()->findOrFail($id);
        $result = $action->execute($establishment, (string) $request->user()->getAuthIdentifier());

        return (new PlatformEstablishmentDetailResource($result->load('group')))->response();
    }

    /**
     * POST /api/v1/platform/establishments/{id}/reject
     */
    public function reject(RejectEstablishmentValidationRequest $request, string $id, RejectEstablishmentAction $action): JsonResponse
    {
        $establishment = Establishment::query()->findOrFail($id);
        $result = $action->execute(
            $establishment,
            (string) $request->validated('reason'),
            (string) $request->user()->getAuthIdentifier(),
        );

        return (new PlatformEstablishmentDetailResource($result->load('group')))->response();
    }
}
