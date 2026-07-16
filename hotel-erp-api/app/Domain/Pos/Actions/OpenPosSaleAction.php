<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Pos\Actions\Inputs\OpenPosSaleInput;
use App\Domain\Pos\Events\PosSaleOpened;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Opens a new POS sale (multivente).
 *
 * Generates a sequential per-establishment number ("R-2026-000123") and
 * marks the table as occupied. Idempotent on table: trying to open a
 * second sale on an occupied table throws.
 */
final class OpenPosSaleAction extends BaseAction
{
    public function execute(OpenPosSaleInput $input, string $serverUserId): PosSale
    {
        return $this->transaction(function () use ($input, $serverUserId): PosSale {
            // Reserve the table if provided.
            if ($input->table_id !== null) {
                $table = PosTable::find($input->table_id);
                if ($table === null) {
                    throw new \RuntimeException("Table {$input->table_id} not found.");
                }
                if ($table->status !== PosTable::STATUS_FREE) {
                    throw new \RuntimeException(
                        "Table {$table->number} is not free (current status: {$table->status}).",
                    );
                }
                $table->markOccupied();
            }

            // Generate sequential number per establishment per day.
            $today = Carbon::today();
            $countToday = PosSale::query()
                ->where('establishment_id', $input->establishment_id)
                ->whereDate('created_at', $today)
                ->withTrashed()
                ->count();
            $sequence = str_pad((string) ($countToday + 1), 6, '0', STR_PAD_LEFT);
            $number = sprintf('R-%s-%s', $today->format('Ymd'), $sequence);

            $sale = PosSale::create([
                'establishment_id' => $input->establishment_id,
                'number' => $number,
                'table_id' => $input->table_id,
                'folio_id' => $input->folio_id,
                'reservation_id' => $input->reservation_id,
                'guest_id' => $input->guest_id,
                'guest_name' => $input->guest_name,
                'covers' => $input->covers,
                'channel' => $input->channel,
                'status' => PosSale::STATUS_OPEN,
                'server_user_id' => $serverUserId,
                'currency' => Establishment::find($input->establishment_id)?->currency ?? 'EUR',
                'opened_at' => now(),
                'notes' => $input->notes,
            ]);

            $this->emit(new PosSaleOpened($sale, $serverUserId));

            return $sale;
        });
    }
}
