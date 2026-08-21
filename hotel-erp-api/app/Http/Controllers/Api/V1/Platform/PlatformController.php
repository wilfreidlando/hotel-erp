<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Subscription\Actions\GetPlatformAnalyticsAction;
use App\Domain\Subscription\Actions\ReactivateSubscriptionAction;
use App\Domain\Subscription\Actions\SuspendSubscriptionAction;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Platform\SuspendPlatformSubscriptionRequest;
use App\Http\Resources\Platform\PlatformGroupResource;
use App\Http\Resources\Platform\PlatformEstablishmentDetailResource;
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
     * Chantier 15 (lot 7) — analytique filtrable par période, plus
     * seulement une fenêtre de 30 jours figée. Logique extraite vers
     * `GetPlatformAnalyticsAction` (règle service.md : un point
     * d'entrée valide, délègue, restitue — ce contrôleur ne
     * contenait auparavant qu'une cinquantaine de lignes de
     * requêtes directes).
     *
     * Query params :
     *   - period : 30d | 90d | ytd (défaut) | 1y | all
     *   - from, to : dates ISO explicites, priment sur `period`
     */
    public function kpis(Request $request, GetPlatformAnalyticsAction $action): JsonResponse
    {
        [$from, $to] = $this->resolvePeriod($request);

        return response()->json(['data' => $action->execute($from, $to)]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriod(Request $request): array
    {
        $now = Carbon::now();
        $explicitFrom = $request->query('from');
        $explicitTo = $request->query('to');
        if ($explicitFrom && $explicitTo) {
            return [Carbon::parse($explicitFrom)->startOfDay(), Carbon::parse($explicitTo)->endOfDay()];
        }

        return match ($request->query('period', 'ytd')) {
            '30d' => [$now->copy()->subDays(30), $now],
            '90d' => [$now->copy()->subDays(90), $now],
            '1y' => [$now->copy()->subYear(), $now],
            'all' => [Carbon::createFromDate(2020, 1, 1), $now],
            default => [$now->copy()->startOfYear(), $now], // ytd
        };
    }

    /**
     * GET /api/v1/platform/tenants
     * Cross-tenant list of every establishment (operational
     * tenant) with its current subscription status. Platform admin
     * only.
     */
    public function tenants(Request $request): JsonResponse
    {
        // `subscription` (Group->subscription, HasOne) porte un global
        // scope groupe (BelongsToGroup) qui filtre par
        // `app.current_group_id` — jamais posé sur une route plateforme
        // cross-groupe, donc une eager-load via la relation donnerait
        // `null` silencieusement.
        //
        // Approche senior : on charge les establishments et leurs
        // groups en une passe, puis on charge les subscriptions hors
        // scope en une deuxième passe indexée par group_id, et on
        // attache manuellement via setRelation. Le Resource ne change
        // pas — il lit toujours `$est->group?->subscription`.
        $tenants = Establishment::query()
            ->with([
                'group',
                // Charge la relation `subscription` du group (HasOne sans
                // scope groupe) en eager-load pour que le Resource puisse
                // y accéder sans lazy-load. Group->subscription est
                // patchée au niveau du modèle pour désactiver le global
                // scope groupe — voir Group::subscription().
                'group.subscription' => fn ($q) => $q->with('plan'),
            ])
            ->orderBy('name')
            ->cursorPaginate(50);

        $groupIds = $tenants->getCollection()
            ->pluck('group_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $subscriptionsByGroupId = Subscription::withoutGroupScope()
            ->with('plan')
            ->whereIn('group_id', $groupIds)
            ->get()
            ->keyBy('group_id');

        $tenants->getCollection()->each(function (Establishment $est) use ($subscriptionsByGroupId): void {
            if ($est->group !== null) {
                $sub = $subscriptionsByGroupId->get($est->group_id);
                if ($sub !== null) {
                    $est->group->setRelation('subscription', $sub);
                }
            }
        });

        return PlatformEstablishmentDetailResource::collection($tenants)->response();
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

            $mrr = 0.0;
            if ($activeSub && $activeSub->plan) {
                $price = (float) $activeSub->plan->price;
                $mrr = $activeSub->plan->billing_period === Plan::PERIOD_YEARLY
                    ? $price / 12.0
                    : $price;
            }

            return [
                'id' => $g->id,
                'name' => $g->name,
                'legal_name' => $g->legal_name,
                'tax_id' => $g->tax_id,
                'country_code' => $g->country_code,
                'status' => $g->status ?? 'active',
                'establishments_count' => (int) $g->establishments_count,
                // Décimales et arrondi sont une propriété de la devise
                // (règle du dépôt) — jamais formatées en dur ici. Le
                // nombre brut part avec sa devise ; l'affichage se fait
                // côté écran via Intl.NumberFormat.
                'mrr' => number_format($mrr, 4, '.', ''),
                'mrr_currency' => $activeSub?->plan?->currency ?? 'XAF',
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
