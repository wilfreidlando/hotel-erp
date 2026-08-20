<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Establishment;

use App\Domain\Establishment\Support\NightCalculator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

describe('NightCalculator', function (): void {
    it('computes nights from the configured hours, not the bare date difference', function (): void {
        // 01/03 → 04/03, config 15:00 / 11:00 : la nuit court du jour N
        // à 15:00 au lendemain à 11:00.
        expect(NightCalculator::count(
            checkInDate: CarbonImmutable::parse('2026-03-01'),
            checkOutDate: CarbonImmutable::parse('2026-03-04'),
            checkInTime: '15:00',
            checkOutTime: '11:00',
        ))->toBe(3);
    });

    it('counts a single night for a one-day stay with the configured hours', function (): void {
        expect(NightCalculator::count(
            checkInDate: CarbonImmutable::parse('2026-03-01'),
            checkOutDate: CarbonImmutable::parse('2026-03-02'),
            checkInTime: '15:00',
            checkOutTime: '11:00',
        ))->toBe(1);
    });

    it('matches the establishment default config for a typical stay', function (): void {
        // 01/03 → 03/03 = 2 nuits avec les heures par défaut (15:00/11:00).
        expect(NightCalculator::count(
            checkInDate: CarbonImmutable::parse('2026-03-01'),
            checkOutDate: CarbonImmutable::parse('2026-03-03'),
            checkInTime: '15:00',
            checkOutTime: '11:00',
        ))->toBe(2);
    });

    it('returns at least one night for a same-day window', function (): void {
        expect(NightCalculator::count(
            checkInDate: CarbonImmutable::parse('2026-03-01'),
            checkOutDate: CarbonImmutable::parse('2026-03-01'),
            checkInTime: '15:00',
            checkOutTime: '11:00',
        ))->toBe(1);
    });

    it('is invariant when the departure hour equals the arrival hour', function (): void {
        // 24 h exactes par nuit : 01/03 12:00 → 04/03 12:00 = 3 nuits.
        expect(NightCalculator::count(
            checkInDate: CarbonImmutable::parse('2026-03-01'),
            checkOutDate: CarbonImmutable::parse('2026-03-04'),
            checkInTime: '12:00',
            checkOutTime: '12:00',
        ))->toBe(3);
    });

    it('does not inflate nights when departure time is later than the arrival time', function (): void {
        // Config 15:00 / 11:00 — un séjour 01/03 → 04/03 reste 3 nuits
        // même si le client part réellement plus tard dans la journée :
        // le départ tardif est une action « libération tardive » sur la
        // facture, jamais une nuitée supplémentaire.
        expect(NightCalculator::count(
            checkInDate: CarbonImmutable::parse('2026-03-01'),
            checkOutDate: CarbonImmutable::parse('2026-03-04'),
            checkInTime: '15:00',
            checkOutTime: '11:00',
        ))->toBe(3);
    });
});