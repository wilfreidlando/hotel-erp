<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Establishment\Actions\DesignateDirectorAction;
use App\Domain\Establishment\Actions\Inputs\DesignateDirectorInput;
use App\Domain\Identity\Actions\Inputs\RevokeRoleInput;
use App\Domain\Identity\Actions\RevokeRoleAction;
use App\Domain\Identity\Models\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Désignation et révocation d'un directeur d'établissement — vue
 * portail groupe (GR-4bis).
 *
 * Équivalent de la closure inline qui vivait dans
 * `routes/api.group.php` (lignes 113-152 avant refactor E-1).
 *
 * Les permissions sont portées par la chaîne de middleware de la
 * route (cf. ADR-0032) — le contrôleur ne fait que valider, déléguer,
 * restituer.
 *
 * `designate()` applique la règle G4-D-020 : l'établissement ciblé
 * doit appartenir au groupe courant. Sans cette vérification serveur,
 * un rattachement groupe permettrait de viser un établissement d'un
 * autre groupe (cf. audit du 9 août 2026, E-3). `index()`/`revoke()`
 * appliquent la même garde.
 *
 * Chantier 7 (23 août 2026, GR-É14bis) — `index()` et `revoke()`
 * n'existaient pas : GR-4bis (§7 de la fiche niveau groupe) prévoit
 * pourtant « désignation et révocation ». `index()` répond aussi à un
 * second problème, distinct : l'écran affichait jusqu'ici « Non
 * renseigné » pour le directeur en poste faute d'un moyen de le
 * savoir sans un appel par établissement (N+1, décision du 21 août
 * 2026 de ne rien ajouter dans ces conditions) — une seule requête,
 * jointe, résout les deux en même temps.
 */
final class GroupDirectorController extends Controller
{
    public function designate(
        Request $request,
        string $establishmentId,
        DesignateDirectorAction $action,
    ): JsonResponse {
        $input = DesignateDirectorInput::fromRequest($request, $establishmentId);

        $pivot = $action->execute($input);

        return response()->json(['data' => $pivot], 201);
    }

    /**
     * Directeurs actuellement en poste dans le groupe — une ligne par
     * établissement ayant un directeur actif (`revoked_at IS NULL`).
     * Un établissement sans directeur désigné n'apparaît simplement
     * pas ; l'écran doit croiser avec sa propre liste d'établissements
     * pour distinguer « aucun directeur » de « pas dans le groupe ».
     */
    public function index(Request $request): JsonResponse
    {
        $groupId = (string) $request->attributes->get('current_group_id');

        $directors = UserRole::query()
            ->whereNull('revoked_at')
            ->whereHas('role', fn ($q) => $q->where('slug', 'director'))
            ->whereHas('establishment', fn ($q) => $q->where('group_id', $groupId))
            ->with(['user:id,name,email', 'establishment:id,name'])
            ->get(['id', 'user_id', 'establishment_id', 'granted_at']);

        return response()->json(['data' => $directors]);
    }

    public function revoke(
        Request $request,
        string $userRoleId,
        RevokeRoleAction $action,
    ): JsonResponse {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:256'],
        ]);

        $groupId = (string) $request->attributes->get('current_group_id');

        $userRole = UserRole::query()
            ->where('id', $userRoleId)
            ->whereHas('role', fn ($q) => $q->where('slug', 'director'))
            ->whereHas('establishment', fn ($q) => $q->where('group_id', $groupId))
            ->firstOrFail();

        $revoked = $action->execute(new RevokeRoleInput(
            user_role_id: (string) $userRole->id,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            reason: $data['reason'] ?? null,
        ));

        return response()->json(['data' => $revoked]);
    }
}
