<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Establishment\Models\Group;
use App\Domain\Platform\Actions\Inputs\UpdatePlatformGroupInput;
use App\Domain\Platform\Actions\UpdatePlatformGroupAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Platform\PlatformGroupResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vue plateforme d'un groupe client (fiche détaillée).
 *
 * Équivalent des closures inline qui vivaient dans
 * `routes/api.platform.php` (lignes 60-70 avant refactor E-1, audit
 * du 9 août 2026).
 *
 * Différences avec `Group\GroupIdentityController` :
 *   - la résolution se fait par `{id}` (paramètre de route), pas par
 *     `current_group_id` ;
 *   - la mise à jour peut porter sur `status` (décision commerciale
 *     de l'éditeur) — le portail groupe, lui, ne le peut pas ;
 *   - la sérialisation passe par `PlatformGroupResource` qui inclut
 *     les compteurs agrégés (établissements, MRR) utiles à
 *     l'éditeur mais hors-périmètre du portail groupe.
 *
 * Le middleware `platform.admin` garantit que l'appelant est
 * super_admin / support / engineering (cf. ADR-0032). Le contrôleur
 * ne re-vérifie rien — faire double-emploi créerait une cible de
 * dérive.
 */
final class PlatformGroupController extends Controller
{
    /**
     * GET /api/v1/platform/groups/{id}
     */
    public function show(string $id): JsonResponse
    {
        $group = Group::query()
            ->withCount('establishments')
            ->findOrFail($id);

        return (new PlatformGroupResource($group))->response();
    }

    /**
     * PATCH /api/v1/platform/groups/{id}
     *
     * Cinq champs autorisés : `name`, `legal_name`, `tax_id`,
     * `country_code`, `status`. La validation est portée par
     * `UpdatePlatformGroupInput::fromRequest()`.
     */
    public function update(
        Request $request,
        string $id,
        UpdatePlatformGroupAction $action,
    ): JsonResponse {
        $input = UpdatePlatformGroupInput::fromRequest($request, $id);

        $group = $action->execute($input);

        return (new PlatformGroupResource($group))->response();
    }
}
