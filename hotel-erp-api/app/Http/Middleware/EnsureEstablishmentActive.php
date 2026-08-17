<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Subscription\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks requests from an establishment that is not exploitable:
 * either its own status forbids it (SA-10 — en attente de validation
 * ou refusé), or its group's SaaS subscription is suspended /
 * cancelled. Used on every establishment-scoped route.
 *
 * SA-É1 (D-007, SA-2) — la souscription est rattachée au groupe, pas
 * à l'établissement : on résout d'abord le groupe propriétaire.
 *
 * SA-É2 (SA-10) — « tout établissement au-delà du premier est en
 * attente et non exploitable jusqu'à validation ». Un établissement
 * `pending_validation` ou `rejected` ne doit produire aucune écriture
 * ni lecture d'exploitation, quel que soit le rattachement de
 * l'utilisateur qui la tente.
 *
 * The cross-tenant reporting endpoints are exempt (they use the
 * `tenancy.disabled` flag and run as the platform admin).
 */
final class EnsureEstablishmentActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(\App\Support\Tenancy\Contracts\TenancyContext::class);
        $establishmentId = $context->currentEstablishmentId();

        if ($establishmentId === null) {
            return $next($request);
        }

        $establishment = Establishment::withoutGlobalScopes()
            ->where('id', $establishmentId)
            ->first(['id', 'group_id', 'status']);

        if ($establishment === null) {
            return $next($request);
        }

        if ($establishment->isPendingValidation() || $establishment->isRejected()) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'ESTABLISHMENT_NOT_EXPLOITABLE',
                    'message' => $establishment->isPendingValidation()
                        ? 'This establishment is pending validation and is not yet exploitable.'
                        : 'This establishment was rejected and is not exploitable.',
                ]],
            ], 403);
        }

        $groupId = $establishment->group_id;

        if ($groupId === null) {
            return $next($request);
        }

        $subscription = Subscription::withoutGroupScope()
            // @audit-grant-id: ADR-0033 §2.5 (cas "support / état global") —
            // Subscription est un agrégat plateforme qui porte un
            // `group_id` mais n'est PAS scopé par le contexte groupe courant
            // à cet instant (ce middleware s'exécute sur des routes
            // établissement, jamais groupe). Le `where('group_id', …)`
            // explicite porte l'isolation par filtre SQL, pas par scope.
            ->where('group_id', $groupId)
            ->whereIn('status', ['active', 'trialing'])
            ->exists();

        if (! $subscription) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'SUBSCRIPTION_INACTIVE',
                    'message' => 'This establishment does not have an active subscription.',
                ]],
            ], 402);
        }

        return $next($request);
    }
}
