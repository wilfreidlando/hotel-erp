<?php

declare(strict_types=1);

namespace App\Support\Sequences;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Atomic, race-free sequence number generator (per-day reset).
 *
 * Used by Purchasing, Inventory and POS for documents that need a
 * daily reset (PO-YYYYMMDD-000123, R-YYYYMMDD-000001, etc.).
 *
 * Coexists with `App\Domain\Configuration\Models\DocumentSequence`
 * which handles yearly/continuous counters for invoices and
 * registration cards. Both target the same underlying table
 * `document_sequences`:
 *   - legacy access: (establishment_id, document_type, date_key)
 *     → daily counter, `current_value` column
 *   - modern access: (establishment_id, document_type) where
 *     date_key IS NULL → yearly counter, `last_value` column
 *
 * Bootstrap: the daily columns were added by migration
 * `2026_08_01_000010_extend_document_sequences_for_daily_reset.php`.
 *
 * Usage:
 *   $num = DocumentSequence::next('purchase_order', $establishmentId, 'PO-'.now()->format('Ymd').'-', now()->format('Ymd'));
 */
final class DocumentSequence
{
    /**
     * Return the next value of the per-day sequence for the given key.
     *
     * @param  string $type  E.g. 'purchase_order', 'purchase_request',
     *                       'goods_receipt', 'stock_transfer',
     *                       'inventory_count', 'pos_sale'.
     * @param  string $establishmentId  Tenant scope.
     * @param  string $prefix  E.g. 'PO-20260801-'.
     * @param  string|null $date  Date key in 'Ymd' format. If null,
     *                            the counter is global (monotonically
     *                            increasing) — not recommended.
     * @return string  The new formatted reference.
     */
    public static function next(
        string $type,
        string $establishmentId,
        string $prefix = '',
        ?string $date = null,
    ): string {
        $lockKey = crc32($establishmentId.'|'.$type.'|'.($date ?? 'all'));
        $datePart = $date !== null ? substr($date, 0, 8) : null;

        return DB::transaction(function () use ($type, $establishmentId, $prefix, $datePart, $lockKey): string {
            DB::statement('SELECT pg_advisory_xact_lock(?)', [$lockKey]);

            $row = DB::table('document_sequences')
                ->where('establishment_id', $establishmentId)
                ->where('document_type', $type)
                ->where('date_key', $datePart)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                DB::statement(
                    'INSERT INTO document_sequences
                       (id, establishment_id, document_type, date_key, current_value, last_value, last_year, created_at, updated_at)
                     VALUES (?, ?, ?, ?, 0, 0, 0, NOW(), NOW())
                     ON CONFLICT (establishment_id, document_type, date_key) DO NOTHING',
                    [Str::uuid()->toString(), $establishmentId, $type, $datePart],
                );
                $row = DB::table('document_sequences')
                    ->where('establishment_id', $establishmentId)
                    ->where('document_type', $type)
                    ->where('date_key', $datePart)
                    ->lockForUpdate()
                    ->first();
            }

            $next = ((int) $row->current_value) + 1;
            DB::table('document_sequences')
                ->where('id', $row->id)
                ->update(['current_value' => $next, 'updated_at' => now()]);

            return $prefix.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        });
    }
}
