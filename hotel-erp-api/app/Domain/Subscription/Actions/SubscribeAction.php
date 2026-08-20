<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Actions\Inputs\SubscribeInput;
use App\Domain\Subscription\Events\SubscriptionStarted;
use App\Domain\Subscription\Exceptions\AlreadySubscribedException;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Subscribes a group to a plan (SA-É1 — D-007, SA-2 : la souscription
 * est rattachée au groupe, jamais à un établissement).
 *
 * Vol.1 §Module 7:
 *   "Un groupe ou établissement souscrit à une offre, ou démarre
 *    une période d'essai gratuit à durée limitée."
 *
 * Business rules:
 *   - The plan must be active.
 *   - The group must not already have an active or trialing
 *     subscription (one sub per group).
 *   - The first period starts NOW; the end depends on
 *     `plan.billing_period` (monthly / yearly).
 *   - If `start_trial = true` and the plan offers `trial_days`,
 *     the subscription starts in TRIALING status and the trial
 *     ends at `trial_ends_at`.
 */
final class SubscribeAction extends BaseAction
{
    public function __construct(
        private readonly GenerateInvoiceAction $generateInvoice,
    ) {}

    public function execute(SubscribeInput $input): Subscription
    {
        return $this->transaction(function () use ($input): Subscription {
            $plan = Plan::findOrFail($input->plan_id);

            if (! $plan->isActive()) {
                throw new \App\Domain\Subscription\Exceptions\PlanNotActiveException(
                    "Plan {$plan->code} is not available for new subscriptions."
                );
            }

            $existing = Subscription::withoutGroupScope()
                ->where('group_id', $input->group_id)
                ->whereIn('status', [
                    Subscription::STATUS_TRIALING,
                    Subscription::STATUS_ACTIVE,
                ])
                ->exists();

            if ($existing) {
                throw new AlreadySubscribedException(
                    "Group {$input->group_id} already has an active subscription."
                );
            }

            $now = Carbon::now();
            $isTrial = $input->start_trial && $plan->trial_days > 0;
            $status = $isTrial ? Subscription::STATUS_TRIALING : Subscription::STATUS_ACTIVE;
            $trialEndsAt = $isTrial ? $now->copy()->addDays($plan->trial_days) : null;
            $periodEndsAt = $this->computePeriodEnd($now, $plan->billing_period, $isTrial, $plan->trial_days);

            $subscription = Subscription::create([
                'plan_id' => $plan->id,
                'group_id' => $input->group_id,
                'status' => $status,
                'trial_ends_at' => $trialEndsAt,
                'current_period_starts_at' => $now,
                'current_period_ends_at' => $periodEndsAt,
            ]);

            $this->emit(new SubscriptionStarted(
                subscription: $subscription,
                plan: $plan,
                isTrial: $isTrial,
                actorId: $input->actor_id,
            ));

            // M7 : « en fin de période, une facture d'abonnement SaaS
            // est générée automatiquement ». Pour la toute première
            // période, il n'y a rien à attendre : émise immédiatement
            // si la souscription démarre payante d'emblée. Un essai
            // gratuit ne génère rien — rien à facturer tant qu'il
            // dure (SA-4) ; la première facture arrive à la
            // conversion, via le renouvellement de période normal
            // (RenewSubscriptionAction, cf. commande de rattrapage).
            if (! $isTrial) {
                $this->generateInvoice->execute($subscription);
            }

            return $subscription;
        });
    }

    private function computePeriodEnd(Carbon $now, string $period, bool $isTrial, int $trialDays): Carbon
    {
        if ($isTrial) {
            return $now->copy()->addDays($trialDays);
        }
        return match ($period) {
            Plan::PERIOD_YEARLY => $now->copy()->addYear(),
            default => $now->copy()->addMonth(),
        };
    }
}
