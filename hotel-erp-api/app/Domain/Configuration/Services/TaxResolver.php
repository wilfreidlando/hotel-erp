<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Services;

use App\Domain\Configuration\Models\Tax;

/**
 * Tax snapshot helper — every line item that involves tax must snapshot
 * the rate at the moment the line is created. After that, even if the
 * Tax row's `rate` column is updated, the historical line keeps its
 * frozen value.
 *
 * Pattern (matches the RatePlan/DailyRate pattern elsewhere):
 *
 *   $tax = TaxResolver::resolveFor($item);            // returns Tax
 *   $rateSnapshot = TaxResolver::snapshotRate($tax);    // decimal(4) as string
 *
 *   // Then on the line itself:
 *   'tax_id'    => $tax?->id,
 *   'tax_rate'  => $rateSnapshot,                       // frozen
 */
final class TaxResolver
{
    /**
     * Return the canonical Tax for a line item.
     *
     * Resolution priority:
     *   1. `tax_id` (FK, preferred)
     *   2. legacy `tax_rate` already set on the item (kept for compatibility)
     *   3. null (no tax)
     */
    public static function resolveFor(object $item): ?Tax
    {
        // FK-based lookup.
        if (! empty($item->tax_id)) {
            /** @var Tax|null $tax */
            $tax = Tax::find($item->tax_id);
            if ($tax !== null) {
                return $tax;
            }
        }

        return null;
    }

    /**
     * Snapshot a decimal rate as a string with 4-decimal precision.
     * Used to freeze the tax rate on a line at issue time.
     */
    public static function snapshotRate(?Tax $tax): string
    {
        if ($tax === null) {
            return '0.0000';
        }
        return number_format((float) $tax->rate, 4, '.', '');
    }

    /**
     * Convenience: snapshot the rate AND keep the tax_id for traceability.
     * Returns an array to spread into a model->create() or model->update().
     *
     * @return array<string, mixed>
     */
    public static function snapshotFor(object $item): array
    {
        $tax = self::resolveFor($item);
        return [
            'tax_id' => $tax?->id,
            'tax_rate' => self::snapshotRate($tax),
        ];
    }
}
