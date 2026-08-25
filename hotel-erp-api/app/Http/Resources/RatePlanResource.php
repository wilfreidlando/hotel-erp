<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Rate\Models\RatePlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON resource for a rate plan.
 *
 * @property RatePlan $resource
 */
final class RatePlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $plan = $this->resource;

        return [
            'id' => $plan->id,
            'establishment_id' => $plan->establishment_id,
            'code' => $plan->code,
            'name' => $plan->name,
            'type' => $plan->type,
            'type_label' => $plan->typeEnum()->label(),
            // Chantier 28 — M8-É8/ADR-0005 : un montant reste une chaîne
            // décimale exacte jusqu'au bord de l'API, jamais un flottant
            // natif (imprécision binaire). Le nombre de décimales à
            // AFFICHER dérive de la devise côté consommateur (front),
            // pas de ce cast.
            'base_rate' => (string) $plan->base_rate,
            'currency' => $plan->currency,
            'valid_from' => $plan->valid_from?->toDateString(),
            'valid_to' => $plan->valid_to?->toDateString(),
            'min_stay' => $plan->min_stay,
            'max_stay' => $plan->max_stay,
            'closed_to_arrival' => (bool) $plan->closed_to_arrival,
            'closed_to_departure' => (bool) $plan->closed_to_departure,
            'min_advance_days' => $plan->min_advance_days,
            'max_advance_days' => $plan->max_advance_days,
            'restrictions' => $plan->restrictions,
            'is_active' => (bool) $plan->is_active,
            'is_publicly_bookable' => $plan->typeEnum()->isPubliclyBookable(),
            // Chantier 28 — M8-20/21/22 (D-078) : statut de cycle de
            // vie (remplace le mécanisme is_published/published_at
            // cassé, M8-É9) et champs canal/pension, jusqu'ici posés
            // en base sans jamais être exposés (M8-É10).
            'status' => $plan->status,
            'is_published' => $plan->isPublished(),
            'description' => $plan->description,
            'is_public' => (bool) $plan->is_public,
            'is_sellable_on_ota' => (bool) $plan->is_sellable_on_ota,
            'includes_breakfast' => (bool) $plan->includes_breakfast,
            'cancellation_policy_id' => $plan->cancellation_policy_id,
            'guarantee_policy_id' => $plan->guarantee_policy_id,
            'has_required_policies' => $plan->hasRequiredPolicies(),
            'room_categories' => $plan->relationLoaded('roomCategories')
                ? $plan->roomCategories->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                ])->all()
                : [],
            'room_category_count' => $plan->relationLoaded('roomCategories')
                ? $plan->roomCategories->count()
                : null,
            'daily_rate_count' => $plan->daily_rates_count ?? null,
            'created_at' => $plan->created_at?->toIso8601String(),
            'updated_at' => $plan->updated_at?->toIso8601String(),
            'deleted_at' => $plan->deleted_at?->toIso8601String(),
        ];
    }
}
