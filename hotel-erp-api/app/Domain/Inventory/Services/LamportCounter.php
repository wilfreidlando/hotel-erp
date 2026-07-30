<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Services;

use Illuminate\Support\Facades\DB;

/**
 * ADR-0004 — Per-establishment Lamport clock.
 *
 * The counter is monotonically increasing. We use PostgreSQL's
 * sequence-scoped UPDATE … RETURNING under a row lock so concurrent
 * writes from different terminals (offline + online) cannot lose
 * ordering.
 *
 * Used by RecordStockMovementAction to assign `stock_movements.
 * lamport_seq` even when the caller does not supply one (online
 * flows). Offline clients can supply their own seq from their
 * local clock (cf. ADR-0004) and the server records the max of
 * local and server clocks for cross-terminal ordering.
 */
final class LamportCounter
{
    public function next(string $establishmentId): int
    {
        return DB::transaction(function () use ($establishmentId): int {
            $row = DB::table('lamport_counters')
                ->where('establishment_id', $establishmentId)
                ->lockForUpdate()
                ->first();
            if ($row === null) {
                DB::table('lamport_counters')->insert([
                    'id' => \Illuminate\Support\Str::uuid()->toString(),
                    'establishment_id' => $establishmentId,
                    'value' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return 1;
            }
            $next = (int) $row->value + 1;
            DB::table('lamport_counters')
                ->where('id', $row->id)
                ->update(['value' => $next, 'updated_at' => now()]);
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
                ->lockForUpdate()
                ->first();
            $current = $row ? (int) $row->value : 0;
            $next = max($current, $observedSeq) + 1;
            if ($row === null) {
                DB::table('lamport_counters')->insert([
                    'id' => \Illuminate\Support\Str::uuid()->toString(),
                    'establishment_id' => $establishmentId,
                    'value' => $next,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('lamport_counters')
                    ->where('id', $row->id)
                    ->update(['value' => $next, 'updated_at' => now()]);
            }
            return $next;
        });
    }
}
