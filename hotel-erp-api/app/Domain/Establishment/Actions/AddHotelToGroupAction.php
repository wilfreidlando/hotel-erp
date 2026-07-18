<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Subscription\Actions\Inputs\SubscribeInput;
use App\Domain\Subscription\Actions\SubscribeAction;
use App\Domain\Subscription\Events\SubscriptionStarted;
use App\Domain\Subscription\Exceptions\PlanLimitReachedException;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Adds a new hotel (Establishment) to an existing Group, alongside
 * a trial subscription (Sprint 6B-1.1).
 *
 * This is the "chain onboarding" path — used when an existing
 * group_admin wants to add a 2nd, 3rd, Nth hotel to their group
 * without going through a full signup. The action is also called
 * by the upcoming onboarding wizard's "Add another hotel" step.
 *
 * Business rules:
 *
 *   1. The caller must own the group (group_admin on the
 *      group) — enforced by the controller's Gate.
 *   2. The new establishment is born `active` (the chain owner
 *      explicitly opted in by clicking "Add").
 *   3. A trial subscription is auto-created for the new
 *      establishment. The plan is chosen by this priority:
 *        a) the group's most recent active or trialing subscription
 *           → mirror its plan + trial policy
 *        b) otherwise the cheapest PUBLIC plan that includes a
 *           trial (Starter, 14 days)
 *   4. The total number of active + trialing establishments in
 *      the group must not exceed the chosen plan's
 *      `included_establishments`. If the chain has outgrown its
 *      plan, the action throws `PlanLimitReachedException` (the
 *      controller surfaces it as 422 with a clear upsell message).
 *
 * Everything runs inside one transaction so either the hotel AND
 * its subscription are created, or nothing is.
 */
final class AddHotelToGroupAction extends BaseAction
{
    public function __construct(
        private readonly CreateEstablishmentAction $createEstablishment,
        private readonly SubscribeAction $subscribe,
    ) {}

    public function execute(AddHotelToGroupInput $input): AddHotelResult
    {
        return $this->transaction(function () use ($input): AddHotelResult {
            $group = Group::query()->findOrFail($input->group_id);

            // 1) Pick the plan (mirror the group's most recent sub,
            //    else fall back to Starter).
            $plan = $this->resolvePlanForGroup($group->id, $input->preferred_plan_code);

            // 2) Enforce the plan's `included_establishments` cap.
            $currentCount = Establishment::query()
                ->where('group_id', $group->id)
                ->whereNull('deleted_at')
                ->where('status', '!=', Establishment::STATUS_ARCHIVED)
                ->count();
            if ($plan->included_establishments !== null
                && $plan->included_establishments > 0
                && $currentCount >= $plan->included_establishments
            ) {
                throw new PlanLimitReachedException(
                    "Votre plan {$plan->name} inclut {$plan->included_establishments} hôtel(s). "
                    . "Vous en avez déjà {$currentCount}. Passez au plan supérieur pour en ajouter d'autres."
                );
            }

            // 3) Create the establishment.
            $createInput = new CreateEstablishmentInput(
                name: $input->name,
                legal_name: $input->legal_name ?? $input->name,
                tax_id: $input->tax_id,
                country_code: $input->country_code,
                timezone: $input->timezone ?? self::defaultTimezoneFor($input->country_code),
                currency: $input->currency,
                star_rating: $input->star_rating,
                category: $input->category,
                brand_id: $input->brand_id,
                address: $input->address,
                coordinates: $input->coordinates,
                check_in_time: $input->check_in_time ?? '15:00',
                check_out_time: $input->check_out_time ?? '11:00',
                settings: $input->settings,
                group_id: $group->id,
                actor_id: $input->actor_id,
            );
            $establishment = $this->createEstablishment->execute($createInput);

            // 4) Auto-provision a trial subscription for the new
            //    hotel. We bypass the controller layer and call the
            //    SubscribeAction directly with the explicit
            //    `start_trial = true` flag.
            $subscription = $this->subscribe->execute(new SubscribeInput(
                establishment_id: $establishment->id,
                plan_id: $plan->id,
                start_trial: true,
                actor_id: $input->actor_id,
            ));

            return new AddHotelResult(
                group: $group,
                establishment: $establishment->refresh(),
                subscription: $subscription,
                plan: $plan,
            );
        });
    }

    /**
     * Pick the most appropriate plan for the new hotel. Priority:
     *   1. Explicit `preferred_plan_code` from the request.
     *   2. The group's most recent active or trialing sub (mirror).
     *   3. The cheapest public plan with a non-zero trial.
     */
    private function resolvePlanForGroup(string $groupId, ?string $preferredCode): Plan
    {
        if ($preferredCode !== null && $preferredCode !== '') {
            $plan = Plan::query()
                ->where('code', $preferredCode)
                ->where('is_active', true)
                ->where('is_public', true)
                ->first();
            if ($plan !== null) {
                return $plan;
            }
        }

        $mirror = Subscription::query()
            ->whereIn('status', [Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE])
            ->whereHas('establishment', function ($q) use ($groupId) {
                $q->where('group_id', $groupId);
            })
            ->orderByDesc('current_period_starts_at')
            ->with('plan')
            ->first();
        if ($mirror !== null && $mirror->plan !== null && $mirror->plan->is_active) {
            return $mirror->plan;
        }

        $fallback = Plan::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->where('trial_days', '>', 0)
            ->orderBy('price')
            ->first();

        if ($fallback === null) {
            throw new \RuntimeException(
                'No public plan with a trial is available — cannot provision a new hotel.'
            );
        }
        return $fallback;
    }

    private static function defaultTimezoneFor(string $countryCode): string
    {
        return match (strtoupper($countryCode)) {
            'FR', 'ES', 'DE', 'IT', 'PT', 'NL', 'BE', 'CH', 'LU', 'AT', 'GR', 'IE', 'PL' => 'Europe/Paris',
            'GB' => 'Europe/London',
            'US', 'CA' => 'America/New_York',
            'MA' => 'Africa/Casablanca',
            'TN' => 'Africa/Tunis',
            'SN', 'CI' => 'Africa/Abidjan',
            'DZ' => 'Africa/Algiers',
            default => 'Europe/Paris',
        };
    }
}
