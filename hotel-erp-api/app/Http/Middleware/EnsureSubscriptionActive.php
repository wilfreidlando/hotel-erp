<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Subscription\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates write traffic by subscription state.
 *
 * SA-É1 (D-007, SA-2) — la souscription est rattachée au **groupe**,
 * pas à l'établissement : on résout d'abord le groupe de
 * l'établissement courant, puis sa souscription unique.
 *
 * Vol.1 §Module 7 Règle de gestion:
 *   "Un établissement dont l'abonnement est suspendu conserve
 *    l'intégralité de ses données pendant la période de grâce
 *    contractuelle, mais perd l'accès fonctionnel à la plateforme."
 *
 * Behavior:
 *   - status = active | trialing  → pass through
 *   - status = suspended         → 423 Locked (read-only grace)
 *   - status = cancelled         → 402 Payment Required (no access)
 *   - no subscription at all      → 402 Payment Required
 *
 * Read traffic (GET/HEAD) is not blocked: the customer keeps
 * access to their data during the grace period.
 */
final class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        if ($establishmentId === null) {
            return $next($request);
        }

        $groupId = Establishment::withoutGlobalScopes()
            ->where('id', $establishmentId)
            ->value('group_id');

        if ($groupId === null) {
            return $next($request);
        }

        $subscription = Subscription::withoutGroupScope()
            ->where('group_id', $groupId)
            ->first();

        if ($subscription === null) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'NO_SUBSCRIPTION',
                    'message' => 'No active subscription for this establishment.',
                ]],
            ], 402);
        }

        $writableMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];
        $isWrite = in_array($request->getMethod(), $writableMethods, true);

        if ($subscription->status === Subscription::STATUS_CANCELLED) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'SUBSCRIPTION_CANCELLED',
                    'message' => 'Your subscription has been cancelled.',
                ]],
            ], 402);
        }

        if ($subscription->status === Subscription::STATUS_SUSPENDED && $isWrite) {
            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => 'SUBSCRIPTION_SUSPENDED',
                    'message' => 'Your subscription is suspended. Read-only access only.',
                    'reason' => $subscription->suspension_reason,
                ]],
            ], 423);
        }

        return $next($request);
    }

    private function resolveEstablishmentId(Request $request): ?string
    {
        $header = $request->header('X-Establishment-Id');
        if (is_string($header) && $header !== '') {
            return $header;
        }
        $user = $request->user();
        if ($user !== null) {
            $val = $user->current_establishment_id ?? null;
            return is_string($val) ? $val : null;
        }
        return null;
    }
}
