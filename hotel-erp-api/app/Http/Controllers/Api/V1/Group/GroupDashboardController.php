<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Establishment\Actions\GetGroupDashboardAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\Group\GroupDashboardResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tableau de bord groupe — consolidation inter-établissements.
 *
 * Source : niveau-groupe/README.md §4.B (ce que le groupe consulte,
 * jamais possédé) et permissions.md §2 (« la consolidation n'est pas
 * une lecture des données d'exploitation par un utilisateur, c'est
 * un service du système, déclenché sous contrôle d'une permission
 * de périmètre groupe »).
 *
 * Corrige GR-É2 : ce contrôleur vivait auparavant dans le namespace
 * `Api\V1\Establishment`, montait la route SANS le middleware
 * `group.context` et refaisait à la main la vérification
 * d'appartenance au groupe — sans jamais vérifier la permission
 * `group.dashboard.view` du catalogue RBAC (ADR-0032). La route
 * elle-même ne portait aucun paramètre `{id}` alors que la méthode
 * l'exigeait : l'endpoint était inatteignable en pratique.
 *
 * L'autorisation est désormais entièrement portée par la chaîne de
 * middleware de la route (`group.context` puis
 * `require.permission:group.dashboard.view`) — ce contrôleur ne fait
 * que déléguer à l'action et restituer.
 */
final class GroupDashboardController extends Controller
{
    public function show(Request $request, GetGroupDashboardAction $action): JsonResponse
    {
        $groupId = (string) $request->attributes->get('current_group_id');

        $data = $action->execute($groupId);

        return (new GroupDashboardResource($data))->response();
    }
}
