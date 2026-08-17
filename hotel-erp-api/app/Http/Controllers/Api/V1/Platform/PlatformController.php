<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Subscription\Actions\ReactivateSubscriptionAction;
use App\Domain\Subscription\Actions\SuspendSubscriptionAction;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Platform\SuspendPlatformSubscriptionRequest;
use App\Http\Resources\Platform\PlatformBrandResource;
use App\Http\Resources\Platform\PlatformGroupResource;
use App\Http\Resources\Platform\PlatformKpiResource;
use App\Http\Resources\Platform\PlatformTenantResource;
use App\Http\Resources\Subscription\SubscriptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Vol.1 §Module 7 — Platform admin endpoints.
 *
 * All routes under /api/v1/platform/* are guarded by
 * {@see \App\Http\Middleware\EnsurePlatformAdmin}. The client-side
 * `PlatformShell` also checks the role, but the server is the
 * source of truth.
 *
 * KPIs are computed on-the-fly from the live `subscriptions` and
 * `establishments` tables. For very large SaaS fleets (10k+ tenants)
 * we'd cache these via Laravel's response cache — out of V1 scope.
 */
final class PlatformController extends Controller
{
    /**
     * GET /api/v1/platform/kpis
     * Returns the SaaS dashboard KPIs:
     *   - active_tenants         : number of Establishments with an
     *                              active or trial subscription
     *   - mrr_eur                 : sum of monthly-priced plans + yearly / 12
     *   - arr_eur                 : mrr_eur * 12
     *   - trial_conversions_30d  : trials that became active in 30d
     *   - establishments_count    : total across all tenants
     *   - churn_rate_30d          : cancellations / active 30d window
     *   - subs_by_plan           : count of active subs grouped by plan
     */
    public function kpis(Request $request): JsonResponse
    {
        $now = Carbon::now();
        $thirtyDaysAgo = $now->copy()->subDays(30);

        $activeStatuses = ['active', 'trialing', 'past_due'];

        $activeSubs = Subscription::withoutGroupScope()
            ->whereIn('status', $activeStatuses);

        $activeCount = (clone $activeSubs)->count();

        $mrrCents = (clone $activeSubs)
            ->with('plan')
            ->get()
            ->sum(function (Subscription $sub) {
                $plan = $sub->plan;
                if ($plan === null) {
                    return 0.0;
                }
                $priceCents = (float) $plan->price;
                return $plan->billing_period === Plan::PERIOD_YEARLY
                    ? $priceCents / 12.0
                    : $priceCents;
            });

        $establishmentsCount = Establishment::query()
            ->where('status', 'active')
            ->count();

        $trialConversions = Subscription::withoutGroupScope()
            ->where('status', 'active')
            ->whereNotNull('current_period_starts_at')
            ->where('current_period_starts_at', '>=', $thirtyDaysAgo)
            ->whereNotNull('trial_ends_at')
            ->count();

        $churnCancelled = Subscription::withoutGroupScope()
            ->where('status', 'cancelled')
            ->whereNotNull('cancelled_at')
            ->where('cancelled_at', '>=', $thirtyDaysAgo)
            ->count();

        $churnRate = $activeCount > 0 ? round($churnCancelled / $activeCount, 4) : 0.0;

        $subsByPlan = Plan::query()
            ->withCount([
                'subscriptions' => fn ($q) => $q->whereIn('status', $activeStatuses),
            ])
            ->where('status', Plan::STATUS_ACTIVE)
            ->orderBy('price')
            ->get()
            ->map(fn (Plan $p) => [
                'plan_code' => $p->code,
                'plan_name' => $p->name,
                'count' => (int) $p->subscriptions_count,
            ])
            ->all();

        $kpis = [
            'active_tenants' => $activeCount,
            'mrr_eur' => number_format($mrrCents, 2, ',', ' '),
            'arr_eur' => number_format($mrrCents * 12, 2, ',', ' '),
            'trial_conversions_30d' => $trialConversions,
            'establishments_count' => $establishmentsCount,
            'churn_rate_30d' => $churnRate,
            'subs_by_plan' => $subsByPlan,
            'as_of' => $now->toIso8601String(),
        ];

        return (new PlatformKpiResource($kpis))->response();
    }

    /**
     * GET /api/v1/platform/tenants
     * Cross-tenant list of every establishment (operational
     * tenant) with its current subscription status. Platform admin
     * only.
     */
    public function tenants(Request $request): JsonResponse
    {
        // `subscription` porte un global scope groupe (BelongsToGroup) qui
        // filtre par `app.current_group_id` — jamais posé sur une route
        // plateforme cross-groupe. `withoutGroupScope()` explicite requis
        // dans la contrainte d'eager-load, sinon chaque souscription
        // remonte `null` silencieusement.
        $query = Establishment::query()
            ->with([
                'group' => fn ($q) => $q->with([
                    'subscription' => fn ($q2) => $q2->withoutGroupScope()->with('plan'),
                ]),
            ]);

        $tenants = $query
            ->orderBy('name')
            ->cursorPaginate(50);

        return PlatformTenantResource::collection($tenants)->response();
    }

    /**
     * GET /api/v1/platform/subscriptions
     * Cross-tenant subscription list — needed by the SaaS dashboard
     * to display every active / trial / past_due account in one view.
     */
    public function subscriptions(Request $request): JsonResponse
    {
        $query = Subscription::withoutGroupScope()
            ->with(['plan', 'pendingPlan', 'group']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($planId = $request->query('plan_id')) {
            $query->where('plan_id', $planId);
        }
        if ($groupId = $request->query('group_id')) {
            $query->where('group_id', $groupId);
        }

        $subs = $query
            ->orderByDesc('created_at')
            ->cursorPaginate(50);

        return SubscriptionResource::collection($subs)->response();
    }

    /**
     * GET /api/v1/platform/groups
     * Cross-tenant list of every Group (operational commercial
     * entity) with aggregated counts (subs, establishments, MRR).
     */
    public function groups(Request $request): JsonResponse
    {
        $activeStatuses = ['active', 'trialing', 'past_due'];

        $groups = Group::query()
            ->withCount('establishments')
            ->orderBy('name')
            ->cursorPaginate(50);

        $data = $groups->getCollection()->map(function (Group $g) use ($activeStatuses) {
            // SA-É1 — une souscription par groupe désormais : plus
            // besoin de passer par la liste de ses établissements.
            $activeSub = Subscription::withoutGroupScope()
                ->where('group_id', $g->id)
                ->whereIn('status', $activeStatuses)
                ->orderByDesc('current_period_starts_at')
                ->with('plan')
                ->first();

            $mrrCents = 0.0;
            if ($activeSub && $activeSub->plan) {
                $priceCents = (float) $activeSub->plan->price;
                $mrrCents = $activeSub->plan->billing_period === Plan::PERIOD_YEARLY
                    ? $priceCents / 12.0
                    : $priceCents;
            }

            return [
                'id' => $g->id,
                'name' => $g->name,
                'legal_name' => $g->legal_name,
                'tax_id' => $g->tax_id,
                'country_code' => $g->country_code,
                'status' => $g->status ?? 'active',
                'establishments_count' => (int) $g->establishments_count,
                'mrr_eur' => number_format($mrrCents, 2, ',', ' '),
                'primary_plan_code' => $activeSub?->plan?->code,
                'primary_plan_name' => $activeSub?->plan?->name,
                'primary_subscription_status' => $activeSub?->status,
                'primary_subscription_ends_at' => $activeSub?->current_period_ends_at?->toIso8601String(),
                'created_at' => $g->created_at?->toIso8601String(),
                'updated_at' => $g->updated_at?->toIso8601String(),
            ];
        });

        return PlatformGroupResource::collection($data)->response();
    }

    /**
     * GET /api/v1/platform/brands
     *
     * SA-É6 — vue plateforme des enseignes, cross-groupe, **lecture
     * seule**. La gestion (créer/modifier/archiver) reste exclusive
     * au groupe (`/api/v1/group/brands`) — l'éditeur consulte, il
     * n'exploite pas ce qui appartient au groupe.
     */
    public function brands(Request $request): JsonResponse
    {
        $query = Brand::withoutGroupScope()
            ->with('group')
            ->withCount('establishments')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('group_id'), fn ($q, $g) => $q->where('group_id', $g))
            ->orderBy('name');

        return PlatformBrandResource::collection($query->cursorPaginate(50))->response();
    }

    /**
     * POST /api/v1/platform/subscriptions/{id}/suspend
     *
     * Cross-tenant admin action: suspend a subscription. Used by the
     * SaaS console when an account goes past-due or violates the
     * platform TOS. The action is recorded in the audit log via
     * {@see SuspendSubscriptionAction}.
     */
    public function suspendSubscription(
        string $id,
        SuspendPlatformSubscriptionRequest $request,
        SuspendSubscriptionAction $action,
    ): JsonResponse {
        $actor = $request->user();
        $reason = (string) $request->input('reason', '');
        $sub = $action->execute($id, $reason, $actor?->id ?? 'platform');

        return (new SubscriptionResource($sub))->response();
    }

    /**
     * POST /api/v1/platform/subscriptions/{id}/reactivate
     *
     * Cross-tenant admin action: bring a suspended subscription back
     * to active. The grace period and current period are preserved
     * (no extension is granted — see ADR).
     */
    public function reactivateSubscription(
        string $id,
        Request $request,
        ReactivateSubscriptionAction $action,
    ): JsonResponse {
        $actor = $request->user();
        $sub = $action->execute($id, $actor?->id ?? 'platform');

        return (new SubscriptionResource($sub))->response();
    }
}
