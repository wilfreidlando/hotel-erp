<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Subscription\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks requests from an establishment whose SaaS subscription is
 * suspended or cancelled. Used on every establishment-scoped route.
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

        $subscription = Subscription::query()
            // @audit-grant-id: ADR-0033 §2.5 (cas "support / état global") —
            // Subscription est un agrégat plateforme qui porte un
            // `establishment_id` mais n'est PAS scopé par tenant (la policy
            // RLS le lit en `bypass_rls = 'true'`). Sans le withoutTenancy(),
            // la requête échouerait dès que le middleware s'exécute avant que
            // le contexte ne soit posé. Le `where('establishment_id', …)`
            // explicite referre l'isolation par filtre SQL, pas par scope.
            ->withoutTenancy()
            ->where('establishment_id', $establishmentId)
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
