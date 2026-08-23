<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Services\PermissionChecker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RequirePermission — middleware qui vérifie une permission.
 *
 * Usage : `Route::middleware(['auth:sanctum', 'require.permission:establishment.reservation.cancel'])`.
 *
 * L'argument est le slug de la permission (string) — résolu via
 * l'enum Permission. Si la permission n'existe pas, le middleware
 * répond 500 (erreur de configuration).
 *
 * Le périmètre actif est déduit de la requête :
 *   - Si la route a un {groupId} → périmètre groupe
 *   - Si la route a un {establishmentId} → périmètre établissement
 *   - Sinon → null (vérification globale de l'utilisateur)
 */
final class RequirePermission
{
    public function __construct(
        private readonly PermissionChecker $checker,
    ) {}

    public function handle(Request $request, Closure $next, string $permissionSlug): Response
    {
        $permission = PermissionEnum::tryFrom($permissionSlug);
        if ($permission === null) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'UNKNOWN_PERMISSION',
                    'message' => "Permission '{$permissionSlug}' inconnue du catalogue.",
                ]],
            ], 500);
        }

        /** @var User|null $user */
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'UNAUTHENTICATED', 'message' => 'Authentification requise.']],
            ], 401);
        }

        $perimeterId = $this->resolvePerimeterId($request, $permission->scope());

        if (! $this->checker->can($user, $permission, $perimeterId)) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'PERMISSION_DENIED',
                    'message' => "Permission '{$permissionSlug}' refusée dans ce périmètre.",
                ]],
            ], 403);
        }

        return $next($request);
    }

    private function resolvePerimeterId(Request $request, RoleScope $expectedScope): ?string
    {
        // Chantier 2 (23 août 2026) — `id` a été retiré de la liste de
        // paramètres reconnue. Ce périmètre doit être la limite
        // d'habilitation (l'établissement ou le groupe visé), jamais
        // l'identifiant d'une ressource quelconque dans son URL — mais
        // `{id}` est le nom de paramètre le plus courant du dépôt
        // (`establishment/rooms/{id}`, `establishment/folios/{id}`,
        // ...), si bien que le laisser dans la liste faisait passer
        // l'id de la ressource comme périmètre. Toute permission
        // `establishment.*` gatée sur une route à `{id}` refusait donc
        // systématiquement (l'id de la ressource ne correspond à aucun
        // rattachement de rôle) — `GET establishment/rooms/{id}`,
        // `GET establishment/folios/{id}` et toute route au même
        // patron étaient inatteignables pour quiconque, y compris un
        // rôle avec la permission requise. Le docblock de cette
        // méthode ne documentait d'ailleurs jamais `id` comme source
        // de périmètre valide — cette entrée dépassait le contrat déjà
        // écrit de la classe.
        //
        // `$expectedScope` était reçu mais jamais lu — corrigé : le
        // périmètre résolu doit correspondre au scope attendu par la
        // permission, pas au premier identifiant trouvé qui pourrait
        // appartenir à un autre niveau (un `{establishmentId}` de
        // route sur une permission `group.*`, par exemple, ne doit
        // jamais être pris pour le périmètre groupe).
        $route = $request->route();
        $params = $route?->parameters() ?? [];

        return match ($expectedScope) {
            RoleScope::ESTABLISHMENT => isset($params['establishmentId'])
                ? (string) $params['establishmentId']
                : $this->stringAttr($request, 'current_establishment_id'),
            RoleScope::GROUP => isset($params['groupId'])
                ? (string) $params['groupId']
                : $this->stringAttr($request, 'current_group_id'),
            RoleScope::PLATFORM => null,
        };
    }

    private function stringAttr(Request $request, string $key): ?string
    {
        $value = $request->attributes->get($key);

        return $value !== null ? (string) $value : null;
    }
}
