<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Services;

use App\Domain\Configuration\Models\Tax;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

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
 *
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T13:
 *   resolveFor() now reads from a tagged cache (Redis tags supported)
 *   and is invalidated by InvalidateConfigurationCacheListener on
 *   every ConfigurationChanged event. Snapshot semantics for line
 *   items remain unchanged: the cached value is only used to resolve
 *   which tax applies; the snapshot itself is written as a string
 *   to the line so future rate changes do not retroactively affect
 *   historical lines.
 */
final class TaxResolver
{
    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Return the canonical Tax for a line item.
     *
     * Resolution priority:
     *   1. `tax_id` (FK, preferred) — read-through cache by id
     *   2. legacy `tax_rate` already set on the item (kept for compatibility)
     *   3. null (no tax)
     */
    public static function resolveFor(object $item): ?Tax
    {
        // FK-based lookup.
        if (! empty($item->tax_id)) {
            $tax = self::findCached((string) $item->tax_id);
            if ($tax !== null) {
                return $tax;
            }
        }

        return null;
    }

    /**
     * Read-through cache: load the Tax by id, optionally from cache.
     */
    public static function findCached(string $taxId): ?Tax
    {
        $cache = app(CacheRepository::class);
        $key = sprintf('tax:%s', $taxId);

        $cached = null;
        if (method_exists($cache, 'tags')) {
            try {
                $cached = $cache->tags('config:tax')->get($key);
            } catch (\Throwable) {
                $cached = null;
            }
        }

        if ($cached !== null) {
            return $cached;
        }

        /** @var Tax|null $tax */
        $tax = Tax::find($taxId);
        if ($tax === null) {
            return null;
        }

        if (method_exists($cache, 'tags')) {
            try {
                $cache->tags('config:tax')->put($key, $tax, self::CACHE_TTL_SECONDS);
            } catch (\Throwable) {
                // Cache failure is non-fatal.
            }
        }

        return $tax;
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