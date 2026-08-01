<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Models\GuestPreference;
use App\Domain\Support\BaseAction;

/**
 * Record a guest preference. Idempotent on (guest_id, category, key)
 * — re-recording updates the value + bumps the confidence_score.
 *
 * Confidence score is computed from origin:
 *   - DECLARED  : 1.0 (the guest told us)
 *   - OBSERVED  : 0.8 (inferred from observation)
 *   - INFERRED  : 0.5 (machine-learned from past stays)
 */
final class RecordGuestPreferenceAction extends BaseAction
{
    public function execute(
        string $guestId,
        string $establishmentId,
        string $category,
        string $key,
        string $value,
        string $origin = GuestPreference::ORIGIN_DECLARED,
        ?string $recordedByUserId = null,
    ): GuestPreference {
        return $this->transaction(function () use (
            $guestId, $establishmentId, $category, $key, $value, $origin, $recordedByUserId,
        ): GuestPreference {
            $confidence = match ($origin) {
                GuestPreference::ORIGIN_DECLARED => 1.0,
                GuestPreference::ORIGIN_OBSERVED => 0.8,
                default => 0.5,
            };

            $existing = GuestPreference::query()
                ->where('guest_id', $guestId)
                ->where('category', $category)
                ->where('key', $key)
                ->first();

            if ($existing !== null) {
                $existing->update([
                    'value' => $value,
                    'origin' => $origin,
                    'confidence_score' => max((float) $existing->confidence_score, $confidence),
                ]);
                return $existing->fresh();
            }

            return GuestPreference::create([
                'guest_id' => $guestId,
                'establishment_id' => $establishmentId,
                'category' => $category,
                'key' => $key,
                'value' => $value,
                'origin' => $origin,
                'confidence_score' => $confidence,
                'recorded_by_user_id' => $recordedByUserId,
            ]);
        });
    }
}