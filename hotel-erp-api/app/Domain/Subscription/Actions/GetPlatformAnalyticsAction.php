<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Domain\Subscription\Models\SubscriptionQuotaUsage;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Chantier 15 (lot 7) — analytique plateforme pour l'éditeur : le
 * produit se vend-il, est-il utilisé, sur la période choisie ?
 *
 * Extrait de `PlatformController::kpis()` (~50 lignes de requêtes
 * dans un contrôleur — contraire à la règle « un point d'entrée
 * valide, délègue, restitue », service.md) et complète le calcul
 * pour couvrir un intervalle de dates, jamais figé à 30 jours.
 *
 * Règle argent respectée : jamais de somme entre devises
 * différentes. Le revenu est rendu **par devise** (`by_currency`),
 * jamais un total unique masquant un mélange XAF/EUR/USD.
 *
 * La tendance de revenu (`revenue.trend`) part des factures SaaS
 * réellement émises (`subscription_invoices`, lot 6) — un montant
 * facturé réel, pas une reconstitution approximative à partir du
 * tarif courant d'un plan qui a pu changer depuis.
 */
final class GetPlatformAnalyticsAction extends BaseAction
{
    private const ACTIVE_STATUSES = ['active', 'trialing', 'past_due'];

    public function execute(Carbon $from, Carbon $to): array
    {
        $now = Carbon::now();

        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'revenue' => $this->revenue($from, $to),
            'subscriptions' => $this->subscriptions($from, $to),
            'establishments' => $this->establishments($from, $to),
            'groups' => $this->groups($from, $to),
            'usage' => $this->usage(),
            'as_of' => $now->toIso8601String(),
        ];
    }

    /**
     * @return array{by_currency: array<string, array<string, mixed>>, trend: list<array<string, mixed>>}
     */
    private function revenue(Carbon $from, Carbon $to): array
    {
        $activeSubs = Subscription::withoutGroupScope()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->with('plan')
            ->get();

        $byCurrency = [];
        foreach ($activeSubs as $sub) {
            $plan = $sub->plan;
            if ($plan === null) {
                continue;
            }
            $currency = $plan->currency;
            $monthly = $plan->billing_period === Plan::PERIOD_YEARLY
                ? (float) $plan->price / 12.0
                : (float) $plan->price;

            $byCurrency[$currency] ??= ['mrr' => 0.0, 'arr' => 0.0, 'active_subscriptions' => 0];
            $byCurrency[$currency]['mrr'] += $monthly;
            $byCurrency[$currency]['active_subscriptions'] += 1;
        }
        foreach ($byCurrency as $currency => $data) {
            $byCurrency[$currency]['arr'] = $data['mrr'] * 12;
        }

        // Facturé réellement émis sur la période, par devise (lot 6).
        $invoicedInPeriod = SubscriptionInvoice::query()
            ->whereBetween('issued_at', [$from, $to])
            ->where('status', '!=', SubscriptionInvoice::STATUS_VOID)
            ->selectRaw('currency, SUM(total) as total')
            ->groupBy('currency')
            ->get();
        foreach ($invoicedInPeriod as $row) {
            $byCurrency[$row->currency] ??= ['mrr' => 0.0, 'arr' => 0.0, 'active_subscriptions' => 0];
            $byCurrency[$row->currency]['invoiced_in_period'] = (float) $row->total;
        }
        foreach ($byCurrency as $currency => $data) {
            $byCurrency[$currency]['invoiced_in_period'] ??= 0.0;
        }

        // Tendance mensuelle — somme des factures émises par mois et
        // par devise, sur toute la période demandée.
        $trendRows = SubscriptionInvoice::query()
            ->whereBetween('issued_at', [$from, $to])
            ->where('status', '!=', SubscriptionInvoice::STATUS_VOID)
            ->selectRaw("to_char(issued_at, 'YYYY-MM') as month, currency, SUM(total) as total")
            ->groupBy('month', 'currency')
            ->orderBy('month')
            ->get();

        $trendByMonth = [];
        foreach ($trendRows as $row) {
            $trendByMonth[$row->month] ??= ['month' => $row->month, 'by_currency' => []];
            $trendByMonth[$row->month]['by_currency'][$row->currency] = (float) $row->total;
        }

        return [
            'by_currency' => $byCurrency,
            'trend' => array_values($trendByMonth),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function subscriptions(Carbon $from, Carbon $to): array
    {
        $activeCount = Subscription::withoutGroupScope()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->count();

        $newInPeriod = Subscription::withoutGroupScope()
            ->whereBetween('created_at', [$from, $to])
            ->count();

        $cancelledInPeriod = Subscription::withoutGroupScope()
            ->where('status', Subscription::STATUS_CANCELLED)
            ->whereNotNull('cancelled_at')
            ->whereBetween('cancelled_at', [$from, $to])
            ->count();

        // Une conversion d'essai = un abonnement qui a eu un
        // `trial_ends_at` et dont la période active en cours a
        // démarré dans la fenêtre (RenewSubscriptionAction fait
        // passer TRIALING → ACTIVE au renouvellement, lot 6).
        $trialConversions = Subscription::withoutGroupScope()
            ->where('status', Subscription::STATUS_ACTIVE)
            ->whereNotNull('trial_ends_at')
            ->whereBetween('current_period_starts_at', [$from, $to])
            ->count();

        $activeAtStartOfPeriod = Subscription::withoutGroupScope()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->where('created_at', '<', $from)
            ->count();
        $churnRate = $activeAtStartOfPeriod > 0
            ? round($cancelledInPeriod / $activeAtStartOfPeriod, 4)
            : 0.0;

        $byPlan = Plan::query()
            ->withCount(['subscriptions' => fn ($q) => $q->whereIn('status', self::ACTIVE_STATUSES)])
            ->where('status', Plan::STATUS_ACTIVE)
            ->orderBy('price')
            ->get()
            ->map(fn (Plan $p) => [
                'plan_code' => $p->code,
                'plan_name' => $p->name,
                'count' => (int) $p->subscriptions_count,
            ])
            ->all();

        $byStatus = Subscription::withoutGroupScope()
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => ['status' => $row->status, 'count' => (int) $row->count])
            ->all();

        return [
            'active_count' => $activeCount,
            'new_in_period' => $newInPeriod,
            'cancelled_in_period' => $cancelledInPeriod,
            'trial_conversions_in_period' => $trialConversions,
            'churn_rate_in_period' => $churnRate,
            'by_plan' => $byPlan,
            'by_status' => $byStatus,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function establishments(Carbon $from, Carbon $to): array
    {
        $activeCount = Establishment::query()->where('status', 'active')->count();
        $newInPeriod = Establishment::query()->whereBetween('created_at', [$from, $to])->count();
        $byStatus = Establishment::query()
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => ['status' => $row->status, 'count' => (int) $row->count])
            ->all();

        return [
            'active_count' => $activeCount,
            'new_in_period' => $newInPeriod,
            'by_status' => $byStatus,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function groups(Carbon $from, Carbon $to): array
    {
        // `Group` ne porte aucun scope de tenancy (c'est le sommet
        // de la hiérarchie) — pas de bypass à faire ici, contrairement
        // à `Subscription`/`Establishment` qui en portent un.
        $activeCount = Group::query()->where('status', 'active')->count();
        $newInPeriod = Group::query()->whereBetween('created_at', [$from, $to])->count();

        // Classement des groupes par montant facturé sur la période
        // (jamais par devise mélangée — chaque ligne porte la sienne).
        $topByRevenue = SubscriptionInvoice::query()
            ->join('subscriptions', 'subscriptions.id', '=', 'subscription_invoices.subscription_id')
            ->join('groups', 'groups.id', '=', 'subscriptions.group_id')
            ->whereBetween('subscription_invoices.issued_at', [$from, $to])
            ->where('subscription_invoices.status', '!=', SubscriptionInvoice::STATUS_VOID)
            ->selectRaw('groups.id as group_id, groups.name as group_name, subscription_invoices.currency, SUM(subscription_invoices.total) as total')
            ->groupBy('groups.id', 'groups.name', 'subscription_invoices.currency')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'group_id' => $row->group_id,
                'group_name' => $row->group_name,
                'currency' => $row->currency,
                'invoiced_in_period' => (float) $row->total,
            ])
            ->all();

        return [
            'active_count' => $activeCount,
            'new_in_period' => $newInPeriod,
            'top_by_revenue' => $topByRevenue,
        ];
    }

    /**
     * Adoption — consommation de quota agrégée, période courante
     * uniquement (les lignes plus anciennes ne sont pas réécrites,
     * cf. docblock SubscriptionQuotaUsage). Un signal d'usage réel
     * du produit, pas seulement du volume commercial.
     *
     * @return array<string, mixed>
     */
    private function usage(): array
    {
        $now = Carbon::now();

        $byMetric = SubscriptionQuotaUsage::query()
            ->where('period_end', '>=', $now)
            ->where('period_start', '<=', $now)
            ->selectRaw('metric, SUM(used) as used, SUM(included) as included')
            ->groupBy('metric')
            ->get()
            ->map(fn ($row) => [
                'metric' => $row->metric,
                'used' => (int) $row->used,
                'included' => (int) $row->included,
            ])
            ->all();

        return ['by_metric' => $byMetric];
    }
}
