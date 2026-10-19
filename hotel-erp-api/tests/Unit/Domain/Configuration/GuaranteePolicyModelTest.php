<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Configuration;

use App\Domain\Configuration\Models\GuaranteePolicy;

uses()->afterEach(function () {
    Mockery::close();
});

/**
 * D-102a — Bug B3.
 *
 * Vérifie que `GuaranteePolicy::isEffectiveOn()` traite correctement
 * les colonnes `effective_from` / `effective_until` ajoutées par la
 * migration `2026_08_28_000001_add_validity_to_guarantee_policies`.
 *
 * Avant le fix : `FolioChargeabilityGuard` lisait ces colonnes mais
 * elles n'existaient pas → fallback `null` → branche jamais prise
 * (mort silencieux).
 * Après le fix : les colonnes sont nullable (préservant
 * l'idempotence du seeder) ; la méthode retourne `true` quand les
 * deux bornes sont `null` (comportement par défaut inchangé).
 */
describe('GuaranteePolicy model — D-102a', function (): void {
    it('is always effective when both bounds are null', function (): void {
        $policy = new GuaranteePolicy([
            'effective_from' => null,
            'effective_until' => null,
        ]);

        expect($policy->isEffectiveOn(now()))->toBeTrue()
            ->and($policy->isEffectiveOn(now()->addYear()))->toBeTrue()
            ->and($policy->isEffectiveOn(null))->toBeTrue();
    });

    it('is not effective before effective_from', function (): void {
        $policy = new GuaranteePolicy([
            'effective_from' => now()->addMonth(),
            'effective_until' => null,
        ]);

        expect($policy->isEffectiveOn(now()))->toBeFalse();
    });

    it('is not effective after effective_until', function (): void {
        $policy = new GuaranteePolicy([
            'effective_from' => null,
            'effective_until' => now()->subDay(),
        ]);

        expect($policy->isEffectiveOn(now()))->toBeFalse();
    });

    it('is effective between bounds', function (): void {
        $policy = new GuaranteePolicy([
            'effective_from' => now()->subMonth(),
            'effective_until' => now()->addMonth(),
        ]);

        expect($policy->isEffectiveOn(now()))->toBeTrue();
    });

    it('accepts string dates', function (): void {
        $policy = new GuaranteePolicy([
            'effective_from' => '2026-01-01',
            'effective_until' => '2026-12-31',
        ]);

        expect($policy->isEffectiveOn('2026-06-15'))->toBeTrue()
            ->and($policy->isEffectiveOn('2027-01-01'))->toBeFalse();
    });
});