<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Actions\Inputs\CreateRatePlanInput;
use App\Domain\Rate\Events\RatePlanCreated;
use App\Domain\Rate\Exceptions\InvalidRatePeriodException;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\RatePlanType;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Support\Facades\DB;

/**
 * Module 8 — Create a new rate plan within the current establishment.
 *
 * The Action is the only place that mutates state. It:
 *   1. Resolves the establishment_id from the active TenancyContext
 *      (the client never controls this — tenancy is server-enforced).
 *   2. Validates the validity window (valid_to >= valid_from,
 *      min_stay <= max_stay, min_advance_days <= max_advance_days).
 *   3. Validates the uniqueness of the (establishment_id, code) pair
 *      (the unique index is the ultimate guard, this is a friendly
 *      check).
 *   4. Verifies that every room_category_id exists in the same
 *      establishment.
 *   5. Persists the plan and syncs the pivot in a single transaction.
 *   6. Emits {@see RatePlanCreated}.
 */
final class CreateRatePlanAction extends BaseAction
{
    private readonly TenancyContext $tenancy;

    public function __construct(
        ?TenancyContext $tenancy = null,
    ) {
        $this->tenancy = $tenancy ?? app(TenancyContext::class);
    }

    public function execute(CreateRatePlanInput $input): RatePlan
    {
        $establishmentId = $this->tenancy->currentEstablishmentId();

        if ($establishmentId === null || $establishmentId === '') {
            throw new \RuntimeException(
                'CreateRatePlanAction requires an active TenancyContext with a non-empty '
                . 'establishment_id. In production this is set by the ScopeToCurrentEstablishment '
                . 'middleware; in tests, the test setUp must bind it (e.g. via '
                . 'app(TenancyContext::class)->set($estId, null, $userId)).'
            );
        }

        // Validate the RatePlanType enum (the API may not enforce a
        // proper enum, the DB column is just a string).
        RatePlanType::from($input->type);

        // Validate the validity window.
        $this->validatePeriod(
            $input->valid_from,
            $input->valid_to,
            $input->min_stay,
            $input->max_stay,
            $input->min_advance_days,
            $input->max_advance_days,
        );

        // Friendly check on the (establishment, code) pair — the
        // unique index still catches a race.
        $duplicate = RatePlan::query()
            ->where('establishment_id', $establishmentId)
            ->where('code', $input->code)
            ->exists();
        if ($duplicate) {
            throw new \DomainException(sprintf(
                "A rate plan with code '%s' already exists in this establishment.",
                $input->code
            ));
        }

        // Verify all room categories exist and belong to this
        // establishment. Tenant RLS already enforces this at the DB
        // layer, but we want a clean 4xx with a useful message.
        $validCategoryIds = RoomCategory::query()
            ->whereIn('id', $input->room_category_ids)
            ->pluck('id')
            ->all();

        $missing = array_values(array_diff($input->room_category_ids, $validCategoryIds));
        if (count($missing) > 0) {
            throw new \DomainException(sprintf(
                "Unknown or cross-tenant room_category_ids: %s",
                implode(', ', $missing)
            ));
        }

        return $this->transaction(function () use ($input, $establishmentId): RatePlan {
            $plan = RatePlan::create([
                'establishment_id' => $establishmentId,
                'code' => $input->code,
                'name' => $input->name,
                'type' => $input->type,
                'base_rate' => $input->base_rate,
                'currency' => $input->currency,
                'valid_from' => $input->valid_from?->format('Y-m-d'),
                'valid_to' => $input->valid_to?->format('Y-m-d'),
                'min_stay' => $input->min_stay ?? RatePlanType::from($input->type)->defaultMinStay(),
                'max_stay' => $input->max_stay ?? 30,
                'closed_to_arrival' => $input->closed_to_arrival,
                'closed_to_departure' => $input->closed_to_departure,
                'min_advance_days' => $input->min_advance_days ?? 0,
                'max_advance_days' => $input->max_advance_days ?? 365,
                'restrictions' => [],
                'is_active' => true,
                'description' => $input->description,
                'is_public' => $input->is_public,
                'is_sellable_on_ota' => $input->is_sellable_on_ota,
                'includes_breakfast' => $input->includes_breakfast,
                'cancellation_policy_id' => $input->cancellation_policy_id,
                'guarantee_policy_id' => $input->guarantee_policy_id,
                // M8-20/D-078 — un tarif naît toujours en brouillon,
                // quoi qu'envoie l'appelant ; seule
                // PublishRatePlanAction le fait passer à `active`.
                'status' => RatePlan::STATUS_DRAFT,
            ]);

            // Sync the pivot with establishment_id stamped on every
            // row (ADR-0002). The DB-level RLS will reject any row
            // that doesn't match the active tenancy.
            DB::table('rate_plan_room_categories')->insert(
                $this->buildPivotRows($plan->id, $establishmentId, $input->room_category_ids)
            );

            $this->emit(new RatePlanCreated(
                ratePlan: $plan->fresh(['roomCategories']),
                actorId: $input->actor_id,
                establishmentId: $establishmentId,
            ));

            return $plan->fresh(['roomCategories']);
        });
    }

    /**
     * Build the pivot rows for the rate-plan ↔ room-category
     * relation. establishment_id is denormalised for RLS scoping.
     *
     * @param array<int,string> $categoryIds
     *
     * @return array<int,array<string,mixed>>
     */
    private function buildPivotRows(string $planId, string $establishmentId, array $categoryIds): array
    {
        $now = now();
        $rows = [];
        foreach ($categoryIds as $categoryId) {
            $rows[] = [
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'rate_plan_id' => $planId,
                'room_category_id' => $categoryId,
                'establishment_id' => $establishmentId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        return $rows;
    }

    /**
     * Validate the validity window and stay/advance restrictions.
     */
    private function validatePeriod(
        ?\DateTimeInterface $validFrom,
        ?\DateTimeInterface $validTo,
        ?int $minStay,
        ?int $maxStay,
        ?int $minAdvanceDays,
        ?int $maxAdvanceDays,
    ): void {
        if ($validFrom === null) {
            throw new InvalidRatePeriodException('valid_from is required.');
        }
        if ($validTo !== null && $validTo < $validFrom) {
            throw new InvalidRatePeriodException(sprintf(
                "valid_to (%s) must be on or after valid_from (%s).",
                $validTo->format('Y-m-d'),
                $validFrom->format('Y-m-d')
            ));
        }
        if ($minStay !== null && $maxStay !== null && $minStay > $maxStay) {
            throw new InvalidRatePeriodException(sprintf(
                "min_stay (%d) must be <= max_stay (%d).",
                $minStay,
                $maxStay
            ));
        }
        if ($minAdvanceDays !== null && $maxAdvanceDays !== null && $minAdvanceDays > $maxAdvanceDays) {
            throw new InvalidRatePeriodException(sprintf(
                "min_advance_days (%d) must be <= max_advance_days (%d).",
                $minAdvanceDays,
                $maxAdvanceDays
            ));
        }
    }
}
