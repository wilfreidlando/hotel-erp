<?php

declare(strict_types=1);

namespace App\Http\Resources\Platform;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Subscription\Models\Subscription;
use App\Http\Resources\ApiResource;
use App\Http\Resources\Subscription\PlanResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Wire format for `/api/v1/platform/tenants` (liste + détail).
 *
 * Chaque ligne est un `Establishment` avec sa subscription parente
 * (héritée du groupe, cf. SA-É1 — D-007) et ses metrics d'usage.
 *
 * Deux modes :
 *   - liste (`PlatformController::tenants()`) : calcule la
 *     subscription parente en eager-load pour éviter le N+1.
 *   - détail (`PlatformEstablishmentDetailController::show()`) :
 *     ajoute les metrics d'usage (users, chambres, occupation).
 */
final class PlatformEstablishmentDetailResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Establishment $est */
        $est = $this->resource;

        $currentSub = $this->resolveCurrentSubscription($est);
        $metrics = $this->resolveMetrics($est);

        return [
            'id' => $est->id,
            'name' => $est->name,
            'legal_name' => $est->legal_name,
            'country_code' => $est->country_code,
            'timezone' => $est->timezone,
            'currency' => $est->currency,
            'star_rating' => $est->star_rating,
            'category' => $est->category,
            'status' => $est->status,
            'validated_at' => $est->validated_at?->toIso8601String(),
            'rejected_at' => $est->rejected_at?->toIso8601String(),
            'rejection_reason' => $est->rejection_reason,
            'group_id' => $est->group_id,
            'group_name' => $est->group?->name,
            'current_subscription' => $currentSub !== null
                ? $this->serializeSubscription($currentSub)
                : null,
            'plan' => $currentSub?->plan !== null ? new PlanResource($currentSub->plan) : null,
            'metrics' => $metrics,
            'created_at' => $est->created_at?->toIso8601String(),
            'updated_at' => $est->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Subscription parente héritée du groupe (cf. SA-É1 — D-007).
     *
     * Charge la subscription via query directe plutôt que via la
     * relation `group.subscription` qui filtre par `app.current_group_id`.
     */
    private function resolveCurrentSubscription(Establishment $est): ?Subscription
    {
        if ($est->group_id === null) {
            return null;
        }
        return Subscription::withoutGroupScope()
            ->with('plan')
            ->where('group_id', $est->group_id)
            ->whereIn('status', ['active', 'trialing', 'past_due'])
            ->orderByDesc('current_period_starts_at')
            ->first();
    }

    private function serializeSubscription(Subscription $sub): array
    {
        return [
            'id' => $sub->id,
            'status' => $sub->status,
            'mrr' => (string) ($sub->plan?->price ?? '0'),
            'currency' => $sub->plan?->currency ?? 'XAF',
            'current_period_starts_at' => $sub->current_period_starts_at?->toIso8601String(),
            'current_period_ends_at' => $sub->current_period_ends_at?->toIso8601String(),
            'days_until_renewal' => $sub->current_period_ends_at !== null
                ? (int) Carbon::now()->diffInDays($sub->current_period_ends_at, false)
                : null,
        ];
    }

    /**
     * Metrics d'usage : utilisateurs, chambres, occupation, réservations
     * aujourd'hui. Calculs SQL directs — pas de modèles metrics
     * pré-agrégés pour l'instant.
     */
    private function resolveMetrics(Establishment $est): array
    {
        $roomsTotal = (int) DB::table('rooms')->where('establishment_id', $est->id)->count();
        $roomsOccupied = (int) DB::table('rooms')
            ->where('establishment_id', $est->id)
            ->whereIn('status', ['occupied_clean', 'occupied_dirty'])
            ->count();
        $roomsVacantClean = (int) DB::table('rooms')
            ->where('establishment_id', $est->id)
            ->where('status', 'vacant_clean')
            ->count();
        $roomsBlocked = (int) DB::table('rooms')
            ->where('establishment_id', $est->id)
            ->where('status', 'blocked')
            ->count();
        $usersActive = (int) DB::table('user_establishment')
            ->where('establishment_id', $est->id)
            ->where('active', true)
            ->whereNull('left_at')
            ->distinct('user_id')
            ->count('user_id');

        $occupancyPct = $roomsTotal > 0
            ? (int) round(($roomsOccupied / $roomsTotal) * 100)
            : 0;

        return [
            'rooms_total' => $roomsTotal,
            'rooms_occupied' => $roomsOccupied,
            'rooms_vacant_clean' => $roomsVacantClean,
            'rooms_blocked' => $roomsBlocked,
            'occupancy_pct' => $occupancyPct,
            'active_users' => $usersActive,
        ];
    }
}
