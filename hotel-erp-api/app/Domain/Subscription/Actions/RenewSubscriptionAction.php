<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Rolls a subscription over to the next billing period.
 *
 * Vol.1 §Module 7:
 *   "Les quotas de notifications et de stockage sont réinitialisés
 *    au début de chaque période de facturation, sauf accord
 *    contractuel explicite de report."
 *
 * Run by a scheduled job at `subscription.current_period_ends_at`:
 *   - Mark the period ended and start a new one.
 *   - Reset the included quotas (a fresh `subscription_quota_usages`
 *     row per metric is created on the next RecordQuotaUsageAction
 *     call).
 *   - Apply a pending downgrade (`pending_plan_id`) if any.
 *   - Generate the recurring invoice.
 */
final class RenewSubscriptionAction extends BaseAction
{
    public function __construct(
        private readonly GenerateInvoiceAction $generateInvoice,
    ) {}

    public function execute(Subscription $subscription): Subscription
    {
        return $this->transaction(function () use ($subscription): Subscription {
            $now = Carbon::now();
            $plan = $subscription->plan;

            // Une période d'essai qui arrive à échéance se convertit
            // en abonnement payant au moment du renouvellement — rien
            // d'autre dans le domaine ne pilotait cette transition
            // (chantier 15, lot 6) : sans ce garde-fou, une
            // souscription restait TRIALING indéfiniment tout en se
            // faisant facturer normalement dès son premier renouvellement.
            if ($subscription->status === Subscription::STATUS_TRIALING) {
                $subscription->status = Subscription::STATUS_ACTIVE;
            }

            // Apply pending plan change (downgrade scheduled at period end).
            if ($subscription->pending_plan_id !== null) {
                $subscription->plan_id = $subscription->pending_plan_id;
                $subscription->pending_plan_id = null;
                $subscription->pending_change_at = null;
            }

            $subscription->current_period_starts_at = $now;
            $subscription->current_period_ends_at = $this->computePeriodEnd($now, $plan->billing_period);
            $subscription->save();

            $this->generateInvoice->execute($subscription);

            return $subscription;
        });
    }

    private function computePeriodEnd(Carbon $now, string $period): Carbon
    {
        return match ($period) {
            Plan::PERIOD_YEARLY => $now->copy()->addYear(),
            default => $now->copy()->addMonth(),
        };
    }
}
