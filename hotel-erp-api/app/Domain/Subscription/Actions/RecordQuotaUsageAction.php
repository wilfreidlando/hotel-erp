<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Events\QuotaExceeded;
use App\Domain\Subscription\Exceptions\QuotaExceededException;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionQuotaUsage;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Records usage of a metered resource and enforces the quota.
 *
 * Vol.1 §Module 7:
 *   "Suivi en temps réel de la consommation réelle des quotas,
 *    avec alertes de dépassement au client et à l'éditeur."
 *   "Gestion des dépassements de quota : facturation à l'usage
 *    au-delà du forfait, ou blocage temporaire selon la politique
 *    commerciale."
 *
 * Behavior:
 *   - Increment the current period's usage row atomically.
 *   - If `plan.overage_policy = block` and the new total exceeds
 *     `plan.included_*`, throw {@see QuotaExceededException}.
 *   - If `plan.overage_policy = charge`, allow the increment
 *     (the overage is billed on the next invoice) and emit
 *     {@see QuotaExceeded} so listeners can notify the customer.
 *   - For `storage_bytes`, the caller passes the new total size
 *     (not a delta). For all other metrics, the caller passes a
 *     delta of 1.
 */
final class RecordQuotaUsageAction extends BaseAction
{
    public function execute(
        string $subscriptionId,
        string $metric,
        int $delta,
        bool $isAbsolute = false,
    ): SubscriptionQuotaUsage {
        return $this->transaction(function () use ($subscriptionId, $metric, $delta, $isAbsolute): SubscriptionQuotaUsage {
            $subscription = Subscription::findOrFail($subscriptionId);

            if (! in_array($subscription->status, [
                Subscription::STATUS_TRIALING,
                Subscription::STATUS_ACTIVE,
            ], true)) {
                throw new QuotaExceededException(
                    metric: $metric,
                    used: 0,
                    included: 0,
                );
            }

            $plan = $subscription->plan;
            $included = $this->includedFor($plan, $metric);
            $now = Carbon::now();
            $periodStart = $subscription->current_period_starts_at ?? $now;
            $periodEnd = $subscription->current_period_ends_at ?? $now;

            $usage = SubscriptionQuotaUsage::query()
                ->where('subscription_id', $subscription->id)
                ->where('metric', $metric)
                ->where('period_start', $periodStart->toDateString())
                ->lockForUpdate()
                ->first();

            if ($usage === null) {
                $usage = SubscriptionQuotaUsage::create([
                    'subscription_id' => $subscription->id,
                    'metric' => $metric,
                    'period_start' => $periodStart->toDateString(),
                    'period_end' => $periodEnd->toDateString(),
                    'used' => 0,
                    'included' => $included,
                ]);
            }

            $newUsed = $isAbsolute ? $delta : $usage->used + $delta;
            $overage = max(0, $newUsed - $included);

            $usage->used = $newUsed;
            $usage->overage = $overage;
            $usage->included = $included;
            $usage->last_recorded_at = $now;
            $usage->save();

            if ($overage > 0) {
                $this->emit(new QuotaExceeded(
                    subscription: $subscription,
                    usage: $usage,
                    metric: $metric,
                    overage: $overage,
                ));

                if ($plan->overage_policy === Plan::OVERAGE_BLOCK) {
                    throw new QuotaExceededException(
                        metric: $metric,
                        used: $newUsed,
                        included: $included,
                    );
                }
            }

            return $usage;
        });
    }

    private function includedFor(Plan $plan, string $metric): int
    {
        return match ($metric) {
            SubscriptionQuotaUsage::METRIC_NOTIFICATIONS_EMAIL,
            SubscriptionQuotaUsage::METRIC_NOTIFICATIONS_SMS,
            SubscriptionQuotaUsage::METRIC_NOTIFICATIONS_WHATSAPP
                => (int) $plan->included_notifications_per_period,
            SubscriptionQuotaUsage::METRIC_STORAGE_BYTES
                => (int) $plan->included_storage_bytes,
            default => 0,
        };
    }
}
