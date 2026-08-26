<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Services;

use App\Domain\Configuration\Models\Currency;

/**
 * Resolves the establishment's working currency at the moment a money
 * document is opened (POS sale, Room Service order, Minibar
 * consumption, Spa booking).
 *
 * Single source of truth for the "no hardcoded EUR" rule (M6-C1 /
 * D-080). The establishment's `currency` column carries an ISO 4217
 * code; `Currency::resolveFor()` returns the matching `Currency` model
 * row if it exists, or a transitory instance with the ISO 4217 default
 * decimal places / rounding increment when the tenant has not
 * customised it. The function never invents a currency code that does
 * not exist in the ISO 4217 map.
 */
final class CurrencyResolver
{
    public function resolve(string $establishmentId): string
    {
        $establishment = \App\Domain\Establishment\Models\Establishment::find($establishmentId);

        if ($establishment === null) {
            // Caller passed a non-existent establishment — the
            // caller-side validation chain has already authorised
            // the user against the establishment scope. We surface
            // the inconsistency rather than masking it with an EUR
            // fallback.
            throw new \RuntimeException(
                "Cannot resolve currency: establishment {$establishmentId} does not exist."
            );
        }

        // `resolveFor` never returns null. If the code column is
        // somehow empty (should never happen in practice), the
        // transitory instance defaults to XAF — the platform's first
        // market (D-027).
        $currency = Currency::resolveFor(
            $establishmentId,
            $establishment->currency ?? 'XAF',
        );

        return (string) $currency->code;
    }
}
