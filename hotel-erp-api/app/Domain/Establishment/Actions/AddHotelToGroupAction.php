<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Subscription\Exceptions\PlanLimitReachedException;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;

/**
 * Adds a new hotel (Establishment) to an existing Group (Sprint 6B-1.1).
 *
 * This is the "chain onboarding" path — used when an existing
 * group_admin wants to add a 2nd, 3rd, Nth hotel to their group
 * without going through a full signup. The action is also called
 * by the upcoming onboarding wizard's "Add another hotel" step.
 *
 * SA-É1 (D-007, SA-2) rewrite — a Group has exactly ONE subscription
 * (never one per establishment). Adding a hotel no longer creates a
 * subscription: it checks the group's EXISTING subscription against
 * its plan's `included_establishments` quota (SA-3), same principle
 * as SA-12 ("un établissement en attente... est décompté du quota
 * disponible pour éviter les créations en rafale" — pending
 * establishments count against quota too, not just active ones).
 *
 * Business rules:
 *
 *   1. The caller must own the group (group_admin on the
 *      group) — enforced by the controller's Gate.
 *   2. The group must already have an active or trialing
 *      subscription — every group used to get one at self-service
 *      signup; that entry point is removed (D-024, écart 1) and not
 *      yet replaced by an invitation-driven equivalent (D-024,
 *      écart 2 — blocked on the Group-level architecture gap, P-É1).
 *   3. The total number of non-archived establishments in the group
 *      must not exceed the subscription's plan's
 *      `included_establishments`. If the chain has outgrown its
 *      plan, the action throws `PlanLimitReachedException` (the
 *      controller surfaces it as 422 with a clear upsell message).
 *
 * SA-É2 (11 août) — le nouvel établissement naît `pending_validation`
 * (décidé par `CreateEstablishmentAction`, qui compte les
 * établissements existants du groupe) : en attente d'approbation du
 * Super administrateur avant toute exploitation.
 */
final class AddHotelToGroupAction extends BaseAction
{
    public function __construct(
        private readonly CreateEstablishmentAction $createEstablishment,
    ) {}

    public function execute(AddHotelToGroupInput $input): AddHotelResult
    {
        return $this->transaction(function () use ($input): AddHotelResult {
            $group = Group::query()->findOrFail($input->group_id);

            $subscription = Subscription::withoutGroupScope()
                ->where('group_id', $group->id)
                ->whereIn('status', [Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE])
                ->with('plan')
                ->first();

            if ($subscription === null || $subscription->plan === null) {
                throw new \RuntimeException(
                    "Group {$group->id} has no active subscription — cannot add a hotel."
                );
            }
            $plan = $subscription->plan;

            // Enforce the plan's `included_establishments` cap.
            //
            // Trouvé en construisant SA-É2 : la RLS de `establishments`
            // est posée sur `id = current_setting('app.current_establishment_id')`
            // (self-référentielle — chaque établissement ne voit que
            // lui-même). Cette action tourne sur une route de
            // PORTAIL GROUPE (`EnsureGroupContext` pose
            // `app.current_group_id`, jamais `app.current_establishment_id`)
            // — sans ce bypass, la requête ci-dessous comptait
            // silencieusement 0 dans tous les cas, désamorçant le
            // contrôle de quota (SA-3) sans jamais échouer ni alerter.
            if (\DB::getDriverName() === 'pgsql') {
                \DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }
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

            return new AddHotelResult(
                group: $group,
                establishment: $establishment->refresh(),
                subscription: $subscription,
                plan: $plan,
            );
        });
    }

    private static function defaultTimezoneFor(string $countryCode): string
    {
        return match (strtoupper($countryCode)) {
            'FR', 'ES', 'DE', 'IT', 'PT', 'NL', 'BE', 'CH', 'LU', 'AT', 'GR', 'IE', 'PL' => 'Europe/Paris',
            'GB' => 'Europe/London',
            'US', 'CA' => 'America/New_York',
            // Cameroun — premier pays d'exploitation (AGENTS.md).
            // Absent de cette liste jusqu'au 21 août 2026 : tout
            // établissement camerounais créé sans fuseau explicite
            // retombait silencieusement sur 'Europe/Paris'.
            'CM' => 'Africa/Douala',
            'MA' => 'Africa/Casablanca',
            'TN' => 'Africa/Tunis',
            'SN', 'CI' => 'Africa/Abidjan',
            'DZ' => 'Africa/Algiers',
            default => 'Europe/Paris',
        };
    }
}
