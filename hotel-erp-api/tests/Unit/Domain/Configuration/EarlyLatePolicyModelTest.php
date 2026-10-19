<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Configuration;

use App\Domain\Configuration\Models\EarlyLatePolicy;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * D-102a — Bug B4.
 *
 * Vérifie que `EarlyLatePolicy::computeEarlyCheckinFeeCents()`
 * utilise bien la colonne `early_checkin_fee_percent` ajoutée par
 * la migration `2026_08_28_000002_add_early_checkin_fee_percent_*`
 * et non la mauvaise colonne `late_checkout_fee_percent`.
 *
 * Avant le fix : copier-coller non corrigé, fallback retournait
 * toujours 0 (colonne inexistante lue).
 * Après le fix : la colonne existe, le calcul est correct.
 */
describe('EarlyLatePolicy model — D-102a', function (): void {
    it('returns 0 within the grace period', function (): void {
        $policy = new EarlyLatePolicy([
            'standard_checkin_time' => '15:00:00',
            'early_checkin_grace_hours' => 3,
            'early_checkin_fee' => 5000.0,
        ]);

        // Arrivée 13h = 2h avant standard, dans la grâce
        expect($policy->computeEarlyCheckinFeeCents(13, 50000))->toBe(0);
    });

    it('returns 0 when arriving after standard time', function (): void {
        $policy = new EarlyLatePolicy([
            'standard_checkin_time' => '15:00:00',
            'early_checkin_grace_hours' => 0,
            'early_checkin_fee' => 5000.0,
        ]);

        // Arrivée 16h = après 15h, pas de frais
        expect($policy->computeEarlyCheckinFeeCents(16, 50000))->toBe(0);
    });

    it('returns flat fee when early_checkin_fee > 0', function (): void {
        $policy = new EarlyLatePolicy([
            'standard_checkin_time' => '15:00:00',
            'early_checkin_grace_hours' => 0,
            'early_checkin_fee' => 5000.0,
            'early_checkin_fee_percent' => null,
        ]);

        // Arrivée 10h = 5h avant standard, hors grâce
        // Fee = 5000 FCFA × 100 = 500 000 centimes (= 5000,00)
        expect($policy->computeEarlyCheckinFeeCents(10, 50000))->toBe(500000);
    });

    it('returns percent-based fee when early_checkin_fee_percent is set (D-102a fix)', function (): void {
        $policy = new EarlyLatePolicy([
            'standard_checkin_time' => '15:00:00',
            'early_checkin_grace_hours' => 0,
            'early_checkin_fee' => 0.0,
            'early_checkin_fee_percent' => 50.0, // 50% du tarif nuit
            'late_checkout_fee_percent' => 999.0, // valeur parasite qui ne doit pas être lue
        ]);

        // Arrivée 10h = 5h avant standard, hors grâce
        // Fee = 50 000 centimes × 50% = 25 000 centimes
        expect($policy->computeEarlyCheckinFeeCents(10, 50000))->toBe(25000);
    });

    it('returns 0 when no fee mode is configured', function (): void {
        $policy = new EarlyLatePolicy([
            'standard_checkin_time' => '15:00:00',
            'early_checkin_grace_hours' => 0,
            'early_checkin_fee' => 0.0,
            'early_checkin_fee_percent' => null,
            'late_checkout_fee_percent' => 25.0, // ne doit pas affecter le calcul early
        ]);

        // Aucun mode configuré → 0
        expect($policy->computeEarlyCheckinFeeCents(10, 50000))->toBe(0);
    });
});