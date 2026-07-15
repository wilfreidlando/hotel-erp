<?php

declare(strict_types=1);

namespace App\Domain\Rate\Models;

/**
 * Module 8 — Tarification (Vol.1 §Module 8).
 *
 * Commercial category of a rate plan. Drives the
 * pricing-engine selection logic, the channel eligibility
 * (public website, OTA, GDS, agent portal) and the
 * reporting taxonomy (revenue split by plan type).
 *
 *  - PUBLIC       : rack rate, visible on the public website
 *  - BAR          : Best Available Rate — auto-recomputed by
 *                   the revenue engine at booking time
 *  - NEGOTIATED   : one-off, agent-issued, not in the catalog
 *  - CORPORATE    : B2B — long-stay contracts, travel managers
 *  - WEEKLY       : published rate for stays ≥ 7 nights
 *  - MONTHLY      : published rate for stays ≥ 28 nights
 */
enum RatePlanType: string
{
    case PUBLIC = 'PUBLIC';
    case BAR = 'BAR';
    case NEGOTIATED = 'NEGOTIATED';
    case CORPORATE = 'CORPORATE';
    case WEEKLY = 'WEEKLY';
    case MONTHLY = 'MONTHLY';

    /**
     * French label for the UI (Vol.1 conventions).
     */
    public function label(): string
    {
        return match ($this) {
            self::PUBLIC => 'Tarif public',
            self::BAR => 'Meilleur tarif disponible',
            self::NEGOTIATED => 'Tarif négocié',
            self::CORPORATE => 'Tarif entreprise',
            self::WEEKLY => 'Tarif séjour hebdomadaire',
            self::MONTHLY => 'Tarif séjour mensuel',
        };
    }

    /**
     * Minimum length-of-stay implied by the plan type, in
     * nights. Used by the pricing engine to auto-default
     * the `min_stay` column on a new plan of this type.
     */
    public function defaultMinStay(): int
    {
        return match ($this) {
            self::WEEKLY => 7,
            self::MONTHLY => 28,
            self::PUBLIC, self::BAR, self::NEGOTIATED, self::CORPORATE => 1,
        };
    }

    /**
     * Is the plan visible on the public booking engine?
     * (NEGOTIATED plans are quote-only and never shown.)
     */
    public function isPubliclyBookable(): bool
    {
        return match ($this) {
            self::PUBLIC, self::BAR, self::WEEKLY, self::MONTHLY => true,
            self::NEGOTIATED, self::CORPORATE => false,
        };
    }
}
