<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Group;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Terminal;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vue groupe des terminaux — agrège les terminaux des établissements
 * du groupe.
 *
 * Équivalent de la closure inline qui vivait dans
 * `routes/api.group.php` (lignes 182-195 avant refactor E-1).
 *
 * La pagination `cursorPaginate` et le filtre `status` sont les
 * corrections appliquées ici par rapport à la closure d'origine
 * (qui faisait `->get()` et renvoyait tout le dataset d'un coup).
 *
 * Note : les actions de cycle de vie d'un terminal — `register`,
 * `revoke`, `decommission` — restent sur `TerminalController` (vue
 * établissement). Le portail groupe les appelle déjà via les routes
 * `/group/terminals/{id}/...` héritées de la migration 7. C'est
 * intentionnel : un terminal n'est pas une ressource du portail
 * groupe — c'est une ressource de l'établissement que le portail
 * groupe voit en lecture agrégée.
 */
final class GroupTerminalController extends Controller
{
    /**
     * GET /api/v1/group/terminals — auth:sanctum + group.context.
     */
    public function index(Request $request): JsonResponse
    {
        $groupId = $request->attributes->get('current_group_id');
        if (! $groupId) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'GROUP_CONTEXT_MISSING', 'message' => 'Contexte groupe manquant.']],
            ], 403);
        }

        $establishmentIds = Establishment::query()
            ->where('group_id', $groupId)
            ->pluck('id');

        $perPage = (int) $request->query('per_page', 50);
        $perPage = max(1, min($perPage, 200));

        $query = Terminal::query()
            ->whereIn('establishment_id', $establishmentIds)
            ->with('establishment:id,name')
            ->when(
                $request->query('status'),
                fn ($q, $status) => $q->where('status', (string) $status),
            )
            ->orderByDesc('created_at');

        return $query->cursorPaginate($perPage)->response();
    }
}
