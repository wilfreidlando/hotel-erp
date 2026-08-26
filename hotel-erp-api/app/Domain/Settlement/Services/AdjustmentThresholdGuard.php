<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Services;

use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Pos\Exceptions\UnauthorizedManagerAdjustmentException;

/**
 * Threshold guard for POS adjustments — closes M19-12 / M6-C4 for the
 * adjustment path.
 *
 * The M19-12 rule is documented as: "a discount, gratuity, or
 * gratuity-equivalent gesture beyond a configured threshold must be
 * approved by a manager". The threshold is per-tenant and per-kind:
 *
 *   - DISCOUNT — `percentage` threshold (% of the sale total) +
 *     `amount` threshold (absolute XAF)
 *   - COMP — `amount` threshold (absolute XAF; the percentage is not
 *     meaningful for a 100% comp)
 *   - GRATUITY, TIP — no threshold (free-form)
 *
 * The guard is **never** silent: when a threshold exists, the request
 * fails (HTTP 422 + `PERMISSION_DENIED`) unless the actor carries the
 * configured `approval_required_above` role. When no threshold exists,
 * the request proceeds — there is no fallback that pretends the rule
 * is not in force.
 *
 * D-081 / D-080 §"Seuils" — the `DefaultConfigurationSeeder` seeds
 * three thresholds at establishment activation (remise > 10 %,
 * COMP > 25 000 XAF, écart caisse > 5 000 XAF). A tenant that wants
 * a more permissive threshold edits the row through
 * `/configuration/thresholds` — it never disables the rule.
 */
final class AdjustmentThresholdGuard
{
    /**
     * Inspect the relevant RoleThreshold rows for the establishment
     * and decide whether the proposed adjustment is within tolerance.
     *
     * Returns silently when the adjustment is authorised (either below
     * threshold or the actor carries the approval role). Throws
     * `UnauthorizedManagerAdjustmentException` otherwise.
     */
    public function assertAuthorised(
        string $establishmentId,
        string $kind,            // DISCOUNT | COMP | GRATUITY | TIP
        float $amount,
        float $saleTotal,
        string $actorUserId,
        callable $actorHasRole,  // fn(string $roleSlug): bool
    ): void {
        // Only DISCOUNT and COMP are threshold-gated.
        $thresholdKind = match ($kind) {
            'DISCOUNT' => 'discount',
            'COMP' => 'comp',
            default => null,
        };

        if ($thresholdKind === null) {
            return;
        }

        $permission = match ($kind) {
            'DISCOUNT' => 'establishment.pos.apply_adjustment',
            'COMP' => 'establishment.pos.apply_adjustment',
        };

        $threshold = $this->resolveThreshold(
            $establishmentId,
            $permission,
            $kind,
            $amount,
            $saleTotal,
        );

        if ($threshold === null) {
            // No threshold configured — the rule is not in force
            // for this tenant. This is **not** a silent fallback;
            // an operator can deliberately disable a threshold by
            // removing the row, but doing so is a deliberate act.
            return;
        }

        // Threshold exists — the actor must carry the approval role.
        // If they do not, refuse.
        if (! $actorHasRole($threshold->approval_required_above ?? 'director')) {
            throw new UnauthorizedManagerAdjustmentException(
                adjustmentKind: $kind,
                thresholdValue: (float) ($threshold->threshold_value ?? 0),
                thresholdType: (string) ($threshold->threshold_type ?? 'amount'),
                requiredRole: (string) ($threshold->approval_required_above ?? 'director'),
            );
        }
    }

    /**
     * Find the threshold that applies to this adjustment. Returns the
     * first matching row by kind (DISCOUNT tries percentage first —
     * the percentage threshold is the percentage of the sale total
     * the discount represents).
     */
    private function resolveThreshold(
        string $establishmentId,
        string $permission,
        string $kind,
        float $amount,
        float $saleTotal,
    ): ?RoleThreshold {
        // DISCOUNT — percentage threshold first
        if ($kind === 'DISCOUNT' && $saleTotal > 0) {
            $percent = ($amount / $saleTotal) * 100;
            $threshold = RoleThreshold::query()
                ->where('establishment_id', $establishmentId)
                ->where('permission', $permission)
                ->where('threshold_type', 'percentage')
                ->orderByDesc('threshold_value')
                ->first();
            if ($threshold !== null && $percent > (float) $threshold->threshold_value) {
                return $threshold;
            }
        }

        // DISCOUNT (absolute) or COMP — amount threshold
        $threshold = RoleThreshold::query()
            ->where('establishment_id', $establishmentId)
            ->where('permission', $permission)
            ->where('threshold_type', 'amount')
            ->orderByDesc('threshold_value')
            ->first();
        if ($threshold !== null && $amount > (float) $threshold->threshold_value) {
            return $threshold;
        }

        return null;
    }
}
