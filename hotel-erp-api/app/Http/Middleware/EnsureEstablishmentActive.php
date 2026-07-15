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
            ->withoutTenancy() // Subscription itself is global; we're checking the tenant's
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
