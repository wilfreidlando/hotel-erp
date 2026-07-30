<?php

declare(strict_types=1);

namespace App\Support\Sequences;

use Illuminate\Support\Facades\DB;

/**
 * Atomic, race-free sequence number generator.
 *
 * Replaces the unsafe `count() + 1` pattern that caused duplicate
 * PO/PR/GR/transfer numbers under concurrent requests. Each
 * sequence key gets its own row in `document_sequences`; the
 * counter is incremented inside a `lockForUpdate()` transaction.
 *
 * Usage:
 *   $num = DocumentSequence::next('purchase_order', $establishmentId);
 *
 * Bootstrap: the table is created by the migration shipped in this
 * commit. A default row is inserted on first call if the row
 * doesn't exist for the given key (idempotent via ON CONFLICT).
 */
final class DocumentSequence
{
    /**
     * Return the next value of the sequence for the given key.
     *
     * @param  string $type  E.g. 'purchase_order', 'purchase_request',
     *                       'goods_receipt', 'stock_transfer',
     *                       'inventory_count', 'pos_sale'.
     * @param  string $establishmentId  Tenant scope.
     * @param  string $prefix  Optional prefix (e.g. 'PO-').
     * @param  string|null $date  Date for the sequence (e.g. 'Ymd').
     *                            If null, the counter is global
     *                            (monotonically increasing).
     * @return string  The new formatted reference.
     */
    public static function next(
        string $type,
        string $establishmentId,
        string $prefix = '',
        ?string $date = null,
    ): string {
        // The lock key is scoped to the establishment + type + date.
        // We use an advisory lock (PostgreSQL) so we don't need a
        // dedicated table — pg_advisory_xact_lock is released at
        // transaction end.
        $lockKey = crc32($establishmentId . '|' . $type . '|' . ($date ?? 'all'));
        $datePart = $date ? substr($date, 0, 8) : null;

        return DB::transaction(function () use ($type, $establishmentId, $prefix, $datePart, $lockKey): string {
            // Acquire the advisory lock for this sequence.
            DB::statement('SELECT pg_advisory_xact_lock(?)', [$lockKey]);

            // Look up the current value (FOR UPDATE — defensive
            // even with the advisory lock, in case someone switches
            // DB engines).
            $row = DB::table('document_sequences')
                ->where('establishment_id', $establishmentId)
                ->where('type', $type)
                ->where('date_key', $datePart)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                // Idempotent insert via ON CONFLICT DO NOTHING. If
                // a parallel request inserted between our SELECT
                // and INSERT, we keep the existing row.
                DB::statement(
                    'INSERT INTO document_sequences
                       (id, establishment_id, type, date_key, current_value, created_at, updated_at)
                     VALUES (?, ?, ?, ?, 0, NOW(), NOW())
                     ON CONFLICT (establishment_id, type, date_key) DO NOTHING',
                    [Uuid::v4(), $establishmentId, $type, $datePart],
                );
                $row = DB::table('document_sequences')
                    ->where('establishment_id', $establishmentId)
                    ->where('type', $type)
                    ->where('date_key', $datePart)
                    ->lockForUpdate()
                    ->first();
            }

            $next = ((int) $row->current_value) + 1;
            DB::table('document_sequences')
                ->where('id', $row->id)
                ->update(['current_value' => $next, 'updated_at' => now()]);

            return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        });
    }
}
