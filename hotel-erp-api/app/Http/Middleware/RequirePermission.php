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
        // Si la route est paramétrée, on utilise le paramètre.
        $route = $request->route();
        if ($route !== null) {
            $params = $route->parameters();
            foreach (['groupId', 'establishmentId', 'id'] as $key) {
                if (isset($params[$key])) {
                    return (string) $params[$key];
                }
            }
        }

        // Sinon, on essaie depuis le contexte de requête (mis
        // par ScopeToCurrentEstablishment ou EnsureGroupContext).
        $attr = $request->attributes->get('current_establishment_id');
        if ($attr !== null) {
            return (string) $attr;
        }
        $attr = $request->attributes->get('current_group_id');
        if ($attr !== null) {
            return (string) $attr;
        }

        return null;
    }
}
