<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ADR-0004 — Per-establishment Lamport clock (Inventory scope).
 *
 * Schema (single source of truth): `database/migrations/2026_07_14_180000_create_lamport_counters_table.php`
 *   columns: id, establishment_id, scope (default 'global'), current_seq, timestamps
 *   UNIQUE (establishment_id, scope)
 *
 * The counter is monotonically increasing per (establishment, scope).
 * We use PostgreSQL's row-level lockForUpdate so concurrent writes
 * from different terminals (offline + online) cannot lose ordering.
 *
 * Used by RecordStockMovementAction to assign `stock_movements.lamport_seq`
 * even when the caller does not supply one (online flows). Offline
 * clients can supply their own seq from their local clock (cf. ADR-0004)
 * and the server records the max of local and server clocks for
 * cross-terminal ordering.
 *
 * Scope is isolated from the Reservation Lamport counter (which uses
 * scope='reservations' from app/Support/Lamport/LamportClock.php) so
 * the two subsystems never collide on the same sequence space.
 */
final class LamportCounter
{
    public const SCOPE = 'inventory_stock_movements';

    public function next(string $establishmentId): int
    {
        return DB::transaction(function () use ($establishmentId): int {
            $row = DB::table('lamport_counters')
                ->where('establishment_id', $establishmentId)
                ->where('scope', self::SCOPE)
                ->lockForUpdate()
                ->first();
            if ($row === null) {
                DB::table('lamport_counters')->insert([
                    'id' => Str::uuid()->toString(),
                    'establishment_id' => $establishmentId,
                    'scope' => self::SCOPE,
                    'current_seq' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return 1;
            }
            $next = (int) $row->current_seq + 1;
            DB::table('lamport_counters')
                ->where('id', $row->id)
                ->update(['current_seq' => $next, 'updated_at' => now()]);
            return $next;
        });
    }

    /**
     * Online + offline reconciliation: bump the clock to at least
     * the supplied value (so the server always honours the highest
     * observed seq across all clients).
     */
    public function observe(string $establishmentId, int $observedSeq): int
    {
        return DB::transaction(function () use ($establishmentId, $observedSeq): int {
            $row = DB::table('lamport_counters')
                ->where('establishment_id', $establishmentId)
                ->where('scope', self::SCOPE)
                ->lockForUpdate()
                ->first();
            $current = $row ? (int) $row->current_seq : 0;
            $next = max($current, $observedSeq) + 1;
            if ($row === null) {
                DB::table('lamport_counters')->insert([
                    'id' => Str::uuid()->toString(),
                    'establishment_id' => $establishmentId,
                    'scope' => self::SCOPE,
                    'current_seq' => $next,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('lamport_counters')
                    ->where('id', $row->id)
                    ->update(['current_seq' => $next, 'updated_at' => now()]);
            }
            return $next;
        });
    }
}
