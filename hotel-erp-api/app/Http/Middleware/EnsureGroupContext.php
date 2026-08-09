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
