<?php

declare(strict_types=1);

use App\Domain\Configuration\Models\RegulatoryMention;
use App\Domain\Configuration\Services\RegulatoryMentionResolver;

/**
 * Chantier 16 — Outillage M1 (M1-19 : mentions réglementaires par
 * classement). Référence ADR-0045 §3.3.
 */

it('resolves the mention for a known country and rating', function (): void {
    RegulatoryMention::query()->create([
        'country_code' => 'CM',
        'star_rating' => 4,
        'mention_label' => 'Hôtel de catégorie 4 étoiles',
        'mention_template' => "Établissement classé {{star_rating}}★ — {{mention_label}}\nNuméro d'agrément : {{license_number}}",
        'is_active' => true,
        'effective_from' => '2026-01-01',
        'effective_until' => null,
    ]);

    $resolver = app(RegulatoryMentionResolver::class);

    $resolved = $resolver->resolve(
        starRating: 4,
        countryCode: 'CM',
        licenseNumber: 'AGR-2026-001',
    );

    expect($resolved)->toContain('4★');
    expect($resolved)->toContain('Hôtel de catégorie 4 étoiles');
    expect($resolved)->toContain('AGR-2026-001');
});

it('falls back to a generic mention when no row matches', function (): void {
    $resolver = app(RegulatoryMentionResolver::class);

    $resolved = $resolver->resolve(
        starRating: 5,
        countryCode: 'JP',
    );

    expect($resolved)->toBe('Établissement hôtelier');
});

it('returns the fallback for invalid star rating', function (): void {
    $resolver = app(RegulatoryMentionResolver::class);

    expect($resolver->resolve(0, 'CM'))->toBe('Établissement hôtelier');
    expect($resolver->resolve(6, 'CM'))->toBe('Établissement hôtelier');
});

it('respects the effective_from and effective_until window', function (): void {
    RegulatoryMention::query()->create([
        'country_code' => 'CM',
        'star_rating' => 3,
        'mention_label' => 'Hôtel 3 étoiles (ancienne)',
        'mention_template' => 'Obsolète {{star_rating}}★',
        'is_active' => true,
        'effective_from' => '2025-01-01',
        'effective_until' => '2025-12-31',
    ]);

    RegulatoryMention::query()->create([
        'country_code' => 'CM',
        'star_rating' => 3,
        'mention_label' => 'Hôtel 3 étoiles (courante)',
        'mention_template' => 'Courante {{star_rating}}★',
        'is_active' => true,
        'effective_from' => '2026-01-01',
        'effective_until' => null,
    ]);

    $resolver = app(RegulatoryMentionResolver::class);

    expect($resolver->resolve(3, 'CM'))->toContain('courante');
});
