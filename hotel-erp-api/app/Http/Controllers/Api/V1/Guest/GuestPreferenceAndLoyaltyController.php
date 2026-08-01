<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Guest;

use App\Domain\Guest\Actions\CreditLoyaltyPointsAction;
use App\Domain\Guest\Actions\RecordGuestPreferenceAction;
use App\Domain\Guest\Actions\RedeemLoyaltyPointsAction;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestPreference;
use App\Domain\Guest\Models\LoyaltyPoint;
use App\Domain\Guest\Models\LoyaltyProgram;
use App\Domain\Support\BaseAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint C5 — M25 (Preferences) + M26 (Loyalty) controller.
 *
 * Two cohesive sub-resources:
 *   /guests/{id}/preferences  (list / upsert / delete)
 *   /guests/{id}/loyalty       (profile + tier)
 *   /loyalty/redeem             (spend points)
 *   /loyalty/tiers              (program config)
 */
final class GuestPreferenceAndLoyaltyController extends Controller
{
    public function __construct(
        private readonly RecordGuestPreferenceAction $recordPref,
        private readonly RedeemLoyaltyPointsAction $redeem,
    ) {}

    // ─── Preferences ─────────────────────────────────────────────────────

    public function listPreferences(string $guestId): JsonResponse
    {
        $prefs = GuestPreference::query()
            ->where('guest_id', $guestId)
            ->orderBy('category')
            ->orderBy('key')
            ->get();
        return response()->json(['data' => $prefs]);
    }

    public function upsertPreference(Request $request, string $guestId): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string'],
            'key' => ['required', 'string', 'max:128'],
            'value' => ['required', 'string'],
            'origin' => ['nullable', 'string', 'in:DECLARED,OBSERVED,INFERRED'],
        ]);

        $guest = Guest::findOrFail($guestId);
        $pref = $this->recordPref->execute(
            guestId: $guest->id,
            establishmentId: $guest->establishmentProfiles()->first()?->establishment_id
                ?? $request->input('establishment_id')
                ?? '',
            category: $validated['category'],
            key: $validated['key'],
            value: $validated['value'],
            origin: $validated['origin'] ?? 'DECLARED',
            recordedByUserId: (string) $request->user()?->getAuthIdentifier(),
        );

        return response()->json(['data' => $pref]);
    }

    public function deletePreference(string $guestId, string $key): JsonResponse
    {
        $deleted = GuestPreference::query()
            ->where('guest_id', $guestId)
            ->where('key', $key)
            ->delete();
        return response()->json(['data' => ['deleted' => $deleted]]);
    }

    // ─── Loyalty ──────────────────────────────────────────────────────────

    /**
     * GET /guests/{id}/loyalty — the guest's profile: current points
     * balance + tier + program configuration.
     */
    public function loyaltyProfile(string $guestId): JsonResponse
    {
        $now = now();
        $balance = (int) LoyaltyPoint::query()
            ->where('guest_id', $guestId)
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->sum('points_delta');

        $program = LoyaltyProgram::query()->first(); // single programme per est
        $tier = $program ? $program->tierFor($balance) : 'BRONZE';

        return response()->json([
            'data' => [
                'guest_id' => $guestId,
                'points_balance' => $balance,
                'tier' => $tier,
                'program' => $program ? [
                    'id' => $program->id,
                    'name' => $program->name,
                    'points_per_euro' => $program->points_per_euro,
                    'thresholds' => [
                        'BRONZE' => $program->tier_bronze_min,
                        'SILVER' => $program->tier_silver_min,
                        'GOLD' => $program->tier_gold_min,
                        'PLATINUM' => $program->tier_platinum_min,
                        'DIAMOND' => $program->tier_diamond_min,
                    ],
                    'benefits' => $program->benefits_json,
                ] : null,
            ],
        ]);
    }

    /**
     * POST /loyalty/redeem — body { guest_id, points, reason }.
     */
    public function redeem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'guest_id' => ['required', 'uuid'],
            'points' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $guest = Guest::findOrFail($validated['guest_id']);
        $estId = $guest->establishmentProfiles()->first()?->establishment_id ?? '';
        if ($estId === '') {
            return response()->json(['errors' => [['code' => 'NO_ESTABLISHMENT']]], 422);
        }

        try {
            $entry = $this->redeem->execute($estId, $guest->id, $validated['points'], $validated['reason']);
        } catch (\RuntimeException $e) {
            return response()->json(['errors' => [['code' => 'INSUFFICIENT_BALANCE', 'message' => $e->getMessage()]]], 422);
        }

        return response()->json(['data' => $entry]);
    }

    /**
     * GET /loyalty/tiers — return the program configuration for the
     * caller's establishment (used by the back-office to render the
     * tier chart).
     */
    public function tiers(Request $request): JsonResponse
    {
        $estId = (string) $request->header('X-Establishment-Id', '');
        if ($estId === '') {
            return response()->json(['data' => null]);
        }
        $program = LoyaltyProgram::query()->where('establishment_id', $estId)->first();
        if ($program === null) {
            return response()->json(['data' => null]);
        }
        return response()->json([
            'data' => [
                'id' => $program->id,
                'name' => $program->name,
                'points_per_euro' => $program->points_per_euro,
                'tiers' => [
                    ['code' => 'BRONZE', 'min_points' => $program->tier_bronze_min],
                    ['code' => 'SILVER', 'min_points' => $program->tier_silver_min],
                    ['code' => 'GOLD', 'min_points' => $program->tier_gold_min],
                    ['code' => 'PLATINUM', 'min_points' => $program->tier_platinum_min],
                    ['code' => 'DIAMOND', 'min_points' => $program->tier_diamond_min],
                ],
                'benefits' => $program->benefits_json,
            ],
        ]);
    }
}