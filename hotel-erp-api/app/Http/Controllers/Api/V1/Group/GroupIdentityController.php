<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Establishment\Models\Group;
use App\Http\Controllers\Controller;
use App\Http\Resources\Establishment\GroupResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Identité juridique du groupe — vue portail groupe.
 *
 * Équivalent des closures inline qui vivaient dans
 * `routes/api.group.php` (lignes 67-84 avant refactor E-1).
 * Le contrôleur reste mince : il résout le groupe via
 * `current_group_id` (positionné par `EnsureGroupContext`) et
 * délègue la sérialisation à `GroupResource`. Aucun calcul, aucune
 * logique métier — la règle S12 est respectée.
 *
 * Le middleware de route impose `group.context` (résolution serveur
 * du périmètre). Ce contrôleur ne re-vérifie rien — faire
 * double-emploi créerait une cible de dérive.
 */
final class GroupIdentityController extends Controller
{
    /**
     * GET /api/v1/group/me — auth:sanctum + group.context.
     *
     * Retourne la fiche du groupe courant (forme `GroupResource`).
     * 404 si l'attribut `current_group_id` est absent ou ne résout
     * aucun groupe — défensif (le middleware devrait avoir rejeté
     * en amont, mais on évite un 500 silencieux).
     */
    public function show(Request $request): JsonResponse
    {
        $groupId = $request->attributes->get('current_group_id');
        if (! $groupId) {
            return $this->groupContextMissing();
        }

        $group = Group::query()->find($groupId);
        if ($group === null) {
            return $this->groupContextMissing();
        }

        return (new GroupResource($group))->response();
    }

    /**
     * PATCH /api/v1/group/me — quatre champs autorisés.
     *
     * Champs acceptés : `name`, `legal_name`, `tax_id`, `country_code`.
     * `status` n'est PAS modifiable par le portail groupe (le statut
     * d'un groupe est une décision commerciale de l'éditeur).
     */
    public function update(Request $request): JsonResponse
    {
        $groupId = $request->attributes->get('current_group_id');
        if (! $groupId) {
            return $this->groupContextMissing();
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:128'],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:128'],
            'tax_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'country_code' => ['sometimes', 'nullable', 'string', 'size:2'],
        ]);

        $group = Group::query()->find($groupId);
        if ($group === null) {
            return $this->groupContextMissing();
        }

        $group->update($data);

        return (new GroupResource($group->fresh()))->response();
    }

    private function groupContextMissing(): JsonResponse
    {
        return response()->json([
            'data' => null,
            'errors' => [['code' => 'GROUP_CONTEXT_MISSING', 'message' => 'Contexte groupe manquant.']],
        ], 403);
    }
}
