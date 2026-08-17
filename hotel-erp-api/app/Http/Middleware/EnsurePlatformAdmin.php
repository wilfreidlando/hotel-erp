<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform-admin guard for /api/v1/platform/* routes.
 *
 * The role check is duplicated client-side in
 * {@see \App\Http\Controllers\Controller} via {@see PlatformShell} —
 * but the server is the source of truth. We refuse 403 to any
 * authenticated user who is NOT `is_platform_admin`.
 *
 * Place AFTER `auth:sanctum` in the route group.
 *
 * Écart trouvé le 11 août 2026 (session SA-É2) : plusieurs lectures
 * cross-tenant du contrôleur plateforme (`PlatformController::tenants()`,
 * `::subscriptions()`, etc.) documentent explicitement leur besoin d'un
 * `withoutGroupScope()` — mais rien ne posait jamais
 * `app.bypass_rls` côté Postgres pour ces routes. Sans lui, la
 * policy RLS (`establishment_tenant_isolation`, `tenant_isolation`
 * sur `subscriptions`…) ne matche ni `app.current_establishment_id`
 * ni `app.current_group_id` — tous deux absents en contexte
 * plateforme — et retourne silencieusement 0 ligne, quel que soit le
 * scope Eloquent retiré. Même famille de bug que l'écart RLS
 * establishments/groupe corrigé plus tôt dans cette session.
 *
 * Le bypass n'est posé qu'APRÈS confirmation `is_platform_admin` —
 * jamais avant — et seulement pour les routes sous ce middleware.
 * `is_local = false` (comme `ScopeToCurrentEstablishment`) : chaque
 * requête HTTP obtient sa propre connexion PDO non persistante
 * (`config/database.php`), donc aucune fuite entre requêtes.
 */
final class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(401, 'Authentification requise.');
        }
        if (! $user->isPlatformAdmin()) {
            abort(403, 'Réservé aux administrateurs de la plateforme.');
        }

        if (\DB::getDriverName() === 'pgsql') {
            \DB::statement("SELECT set_config('app.bypass_rls', 'true', false)");
        }

        return $next($request);
    }
}
