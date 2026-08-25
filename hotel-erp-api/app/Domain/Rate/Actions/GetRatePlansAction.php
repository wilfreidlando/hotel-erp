<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Models\RatePlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Module 8 — List rate plans (paginated, filterable).
 *
 * Reads from the rate_plans table through the global TenantScope,
 * so the result is automatically restricted to the current
 * establishment. The caller can filter by `is_active` and
 * `type`. The room-categories relationship is eager-loaded so the
 * resource can render without an N+1.
 */
final class GetRatePlansAction
{
    /**
     * @return LengthAwarePaginator<RatePlan>
     */
    public function execute(
        ?bool $isActive = null,
        ?string $type = null,
        int $perPage = 20,
        // Chantier 28 — M8-É9 : ce filtre n'existait pas du tout —
        // RatePlanSection (création de réservation) envoie déjà
        // `{status: "active"}` depuis toujours, silencieusement
        // ignoré jusqu'ici, laissant proposer tout tarif, publié ou non.
        ?string $status = null,
    ): LengthAwarePaginator {
        return RatePlan::query()
            ->when($isActive !== null, fn ($q) => $q->where('is_active', $isActive))
            ->when($type !== null, fn ($q) => $q->where('type', $type))
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->with(['roomCategories'])
            ->withCount('dailyRates')
            ->orderBy('name')
            ->paginate(min($perPage, 100));
    }
}
