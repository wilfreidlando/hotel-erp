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

        // D-086 — distinction suspended vs cancelled, et grâce en
        // lecture pour suspended. Avant : tout statut hors
        // `active|trialing` était collapsé en 402 SUBSCRIPTION_INACTIVE
        // qui bloquait aussi les lectures — incompatible avec la spec
        // Vol.1 §Module7 (« suspended = grace period en lecture »).
        // Maintenant :
        //   - `active` / `trialing` : 200, normal
        //   - `suspended` : 200 sur GET/HEAD, 423 sur POST/PUT/PATCH/DELETE
        //   - `past_due` : 402 (impayé réel)
        //   - `cancelled` / `expired` / null : 402 (no access)
        $subscription = Subscription::withoutGroupScope()
            // @audit-grant-id: ADR-0033 §2.5 — voir commentaire legacy.
            ->where('group_id', $groupId)
            ->first(['status']);

        if ($subscription === null) {
            return $this->deny(
                402,
                'SUBSCRIPTION_INACTIVE',
                'This establishment does not have an active subscription.',
            );
        }

        $status = $subscription->status;

        if (in_array($status, ['active', 'trialing'], true)) {
            return $next($request);
        }

        if ($status === 'suspended') {
            $method = strtoupper($request->getMethod());
            if (in_array($method, ['GET', 'HEAD'], true)) {
                // Grâce lecture : on laisse passer, l'UI sait gérer.
                return $next($request);
            }
            return $this->deny(
                423,
                'SUBSCRIPTION_SUSPENDED_READ_ONLY',
                'Subscription is suspended. Read-only grace period; writes are blocked.',
            );
        }

        // past_due / cancelled / expired / null-any-other
        return $this->deny(
            402,
            'SUBSCRIPTION_INACTIVE',
            sprintf('Subscription status "%s" blocks access to this establishment.', $status),
        );
    }

    private function deny(int $httpStatus, string $code, string $message): Response
    {
        return response()->json([
            'data' => null,
            'errors' => [[
                'code' => $code,
                'message' => $message,
            ]],
        ], $httpStatus);
    }
}
