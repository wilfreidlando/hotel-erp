<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Establishment\Models\Establishment;
use App\Http\Controllers\Controller;
use App\Http\Resources\Platform\PlatformEstablishmentDetailResource;
use Illuminate\Http\JsonResponse;

/**
 * Vue plateforme d'un établissement client (fiche détaillée).
 *
 * L'éditeur SaaS peut inspecter n'importe quel établissement de
 * n'importe quel groupe. La garde applicative
 * (`EnsurePlatformAdmin`) garantit que l'appelant a les droits
 * plateforme ; le contrôleur ne re-vérifie rien.
 *
 * C'est l'équivalent plateforme de
 * `Establishment\EstablishmentIdentityController::show()` côté
 * portail établissement — mais sans les garde-fous de périmètre
 * (puisque l'éditeur SaaS est par construction cross-tenant).
 */
final class PlatformEstablishmentDetailController extends Controller
{
    /**
     * GET /api/v1/platform/tenants/{id}
     */
    public function show(string $id): JsonResponse
    {
        $est = Establishment::query()
            ->with('group')
            ->findOrFail($id);

        return (new PlatformEstablishmentDetailResource($est))->response();
    }
}
