<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Guest\Actions\RejectGuestCorrespondenceAction;
use App\Domain\Guest\Actions\SplitGuestCorrespondenceAction;
use App\Domain\Guest\Actions\ValidateGuestCorrespondenceAction;
use App\Domain\Guest\Models\GuestCorrespondence;
use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Http\Controllers\Controller;
use App\Http\Resources\Group\GuestCorrespondenceClusterResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Module 24 — Annuaire de correspondance (D-009, D-035). Périmètre
 * groupe : l'annuaire ne contient aucune donnée client (M24-2), le
 * groupe ne fait que déclarer et faire valider des correspondances
 * entre fiches d'établissements.
 *
 * Un point d'entrée : valide (habilitation + périmètre groupe déjà
 * garanti par `group.context` + `require.permission`), délègue aux
 * Actions, restitue.
 */
final class GuestCorrespondenceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $groupId = $request->attributes->get('current_group_id');

        // M24-2/M24-3 : l'annuaire lit des fiches de plusieurs
        // établissements par construction — c'est sa fonction, sous
        // l'habilitation groupe dédiée (`group.directory.read`),
        // jamais une fuite. `Guest` est scopé par établissement
        // (`BelongsToTenant`) ; aucun `current_establishment_id`
        // n'existe dans un contexte groupe, donc la portée globale
        // masquerait silencieusement toutes les fiches sans ce repli
        // explicite.
        $clusters = GuestCorrespondenceCluster::query()
            ->where('group_id', $groupId)
            ->when(
                $request->query('status'),
                fn ($q, $status) => $q->where('status', $status),
            )
            ->with([
                'members.establishment',
                'members.guest' => fn ($q) => $q->withoutTenancy(),
            ])
            ->orderByDesc('proposed_at')
            ->paginate((int) $request->query('per_page', 25));

        return GuestCorrespondenceClusterResource::collection($clusters)->response();
    }

    public function validateMatch(string $id, ValidateGuestCorrespondenceAction $action): JsonResponse
    {
        $cluster = GuestCorrespondenceCluster::findOrFail($id);
        $confirmed = $action->execute($cluster, (string) request()->user()?->getAuthIdentifier());

        return (new GuestCorrespondenceClusterResource($confirmed->load([
            'members.establishment',
            'members.guest' => fn ($q) => $q->withoutTenancy(),
        ])))->response();
    }

    public function reject(string $id, RejectGuestCorrespondenceAction $action): JsonResponse
    {
        $cluster = GuestCorrespondenceCluster::findOrFail($id);
        $rejected = $action->execute($cluster, (string) request()->user()?->getAuthIdentifier());

        return (new GuestCorrespondenceClusterResource($rejected->load([
            'members.establishment',
            'members.guest' => fn ($q) => $q->withoutTenancy(),
        ])))->response();
    }

    public function split(string $memberId, Request $request, SplitGuestCorrespondenceAction $action): JsonResponse
    {
        $member = GuestCorrespondence::findOrFail($memberId);
        $action->execute(
            $member,
            (string) $request->user()?->getAuthIdentifier(),
            (string) $request->input('reason', ''),
        );

        return response()->json(['data' => ['split' => true]]);
    }
}
