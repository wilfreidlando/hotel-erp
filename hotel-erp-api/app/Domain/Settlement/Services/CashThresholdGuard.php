<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Services;

use App\Domain\Cash\Exceptions\UnauthorizedCashSessionClosureException;
use App\Domain\Configuration\Models\RoleThreshold;

/**
 * Threshold guard for cash-session closures — closes M31-3 / M6-C4
 * for the cash path.
 *
 * The M31-3 rule: an écart de caisse (discrepancy between theoretical
 * and actual counted cash) beyond a configured threshold requires a
 * manager/director validation. The threshold is per-tenant and of
 * type `amount` (absolute XAF).
 *
 * The guard is **never** silent: when a threshold exists, the request
 * fails (HTTP 422 + `PERMISSION_DENIED`) unless the actor carries the
 * configured `approval_required_above` role. When no threshold
 * exists, the request proceeds — an operator can deliberately disable
 * a threshold by removing the row, but doing so is a deliberate act.
 *
 * D-081 — `DefaultConfigurationSeeder` seeds the threshold at
 * establishment activation (5 000 XAF → `director`).
 */
final class CashThresholdGuard
{
    /**
     * Inspect the relevant RoleThreshold row for the establishment and
     * decide whether the cash-session closure is within tolerance.
     *
     * Returns silently when authorised (either below threshold or the
     * actor carries the approval role). Throws
     * `UnauthorizedCashSessionClosureException` otherwise.
     */
    public function assertAuthorised(
        string $establishmentId,
        float $discrepancy,
        string $actorUserId,
        callable $actorHasRole,
    ): void {
        // Threshold only applies when there is a discrepancy. A
        // perfectly balanced session is always authorised.
        if (abs($discrepancy) < 0.01) {
            return;
        }

        $threshold = RoleThreshold::query()
            ->where('establishment_id', $establishmentId)
            ->where('permission', 'establishment.cashier.close_session')
            ->where('threshold_type', 'amount')
            ->orderByDesc('threshold_value')
            ->first();

        if ($threshold === null) {
            // No threshold configured — the rule is not in force for
            // this tenant. This is **not** a silent fallback; an
            // operator can deliberately disable the rule by removing
            // the row.
            return;
        }

        $thresholdValue = (float) $threshold->threshold_value;
        if (abs($discrepancy) <= $thresholdValue) {
            // Discrepancy is below or equal to the threshold —
            // closure is authorised without manager escalation.
            return;
        }

        $requiredRole = (string) ($threshold->approval_required_above ?? 'director');
        if (! $actorHasRole($requiredRole)) {
            throw UnauthorizedCashSessionClosureException::forDiscrepancy(
                discrepancy: $discrepancy,
                thresholdValue: $thresholdValue,
                requiredRole: $requiredRole,
            );
        }
    }
}
