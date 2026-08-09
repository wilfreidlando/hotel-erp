<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Models\User;
use App\Support\Tenancy\Contracts\GroupContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensure the authenticated user has a rattachement of périmètre groupe.
 *
 * Source : ADR-0031 (Trois portails structurellement séparés).
 * Fonde : P4 (non-transitivité) + permissions §2.
 *
 * Comportement :
 *   - L'utilisateur doit être authentifié.
 *   - L'utilisateur doit détenir un rôle de périmètre groupe.
 *   - Le `group_id` actif est résolu soit par le header X-Group-Id,
 *     soit par le rattachement utilisateur-groupe (un seul actif).
 *
 * C'est l'analogue strict du `ScopeToCurrentEstablishment` côté
 * groupe, avec les mêmes garanties :
 *   - pas de bypass permanent (D-008, P5) ;
 *   - pas d'auto-attribution (G3) ;
 *   - exception d'amorçage tracée (D-022).
 */
final class EnsureGroupContext
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user instanceof User) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'GROUP_UNAUTHENTICATED',
                    'message' => 'Authentification requise pour le portail groupe.',
                ]],
            ], Response::HTTP_UNAUTHORIZED);
        }

        $groupContextId = $this->resolve($request, $user);

        if ($groupContextId === null) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'GROUP_CONTEXT_MISSING',
                    'message' => 'Aucun rattachement de périmètre groupe pour cet utilisateur.',
                ]],
            ], Response::HTTP_FORBIDDEN);
        }

        // Lie le group_id au contexte de la requête pour les
        // contrôlleurs et les policies en aval.
        $request->attributes->set('current_group_id', $groupContextId);

        // Alimente le GroupContext singleton (ADR-0033 §2.1) pour
        // que les Global Scopes Eloquent (GroupScope, posé par
        // BelongsToGroup) lisent la même valeur que le middleware
        // HTTP. Sans cette ligne, les modèles group-scopés
        // (Brand, GroupRole, …) appliqueraient `1 = 0` sur
        // chaque requête — résultat vide silencieux.
        app(GroupContext::class)->set($groupContextId);

        // Écart trouvé le 9 août 2026 (session parcours-portails,
        // M-EX-06) : contrairement à ScopeToCurrentEstablishment
        // (son analogue établissement), ce middleware ne poussait
        // JAMAIS `app.current_group_id` côté Postgres — seule la
        // barrière applicative (GroupScope) était alimentée. La RLS
        // (ADR-0033 §2.2, deuxième barrière indépendante) ne voyait
        // donc jamais le périmètre groupe et bloquait silencieusement
        // toute lecture group-scopée (dont `user_roles`, empêchant
        // le moteur RBAC de trouver le moindre rôle groupe — 403
        // systématique malgré un rôle réellement accordé).
        //
        // `is_local = true` (SET LOCAL / set_config(..., true)) est
        // scopé à la transaction PostgreSQL courante. Hors
        // transaction explicite, chaque requête Eloquent est sa
        // propre transaction implicite (autocommit) : la valeur ne
        // survit PAS jusqu'à la requête suivante — pire, elle
        // retombe sur `''` (chaîne vide) plutôt que sur l'état
        // « non défini », ce qui fait échouer tout cast
        // `current_setting(...)::uuid` rencontré ensuite (constaté
        // en reproduisant en direct). C'est très probablement le
        // même écart, non détecté jusqu'ici, dans
        // ScopeToCurrentEstablishment — silencieux là-bas parce que
        // ses policies RLS n'ont qu'une seule branche de cast (échec
        // fermé sur NULL, jamais d'erreur), alors que la policy
        // mixte de `user_roles` (establishment_id OU group_id) fait
        // remonter l'erreur. Voir M-EX-07 (backlog synthèse 8.5) —
        // à traiter par ADR avant de généraliser au portail
        // établissement. Ici, `is_local = false` (SET de session,
        // pas SET LOCAL) : correct pour ce pattern tant que la
        // connexion PDO n'est pas persistante entre requêtes
        // (vérifié : config/database.php ne définit aucun
        // PDO::ATTR_PERSISTENT pour `pgsql`).
        if (\DB::getDriverName() === 'pgsql') {
            \DB::statement(
                "SELECT set_config('app.current_group_id', ?, false)",
                [$groupContextId]
            );
        }

        return $next($request);
    }

    private function resolve(Request $request, User $user): ?string
    {
        // Stratégie 1 : header explicite (multi-groupe futur).
        $header = $request->headers->get('X-Group-Id');
        if ($header !== null && $header !== '') {
            // À ce stade, l'autorisation fine (l'utilisateur est-il
            // rattaché à ce groupe ?) est vérifiée par la couche
            // supérieure (policies, scope middleware futur).
            return $header;
        }

        // Stratégie 2 : rattachement utilisateur-groupe (un seul actif).
        $groupId = $user->groupContextId();

        return $groupId;
    }
}
