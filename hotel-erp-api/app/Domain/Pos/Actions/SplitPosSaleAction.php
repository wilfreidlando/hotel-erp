<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Actions\Inputs\SplitPosSaleInput;
use App\Domain\Pos\Events\PosSaleLineAdded;
use App\Domain\Pos\Events\PosSaleOpened;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use RuntimeException;

/**
 * ADR-0029 enhancement — Splits an open sale into N sub-sales.
 *
 * Each split sub-result inherits:
 *  - the same establishment_id, currency, channel
 *  - the same table_id (unless overridden in the split)
 *  - a new sequential number R-YYYYMMDD-NNNNN
 *  - the parent_pos_sale_id reference
 *
 * Lines are MOVED (not copied) from the parent to the sub-sales.
 * The parent sale is left with the remaining lines.
 *
 * The original sale's totals are recomputed.
 */
final class SplitPosSaleAction extends BaseAction
{
    public function execute(SplitPosSaleInput $input, string $actorUserId): array
    {
        return $this->transaction(function () use ($input, $actorUserId): array {
            /** @var PosSale $parent */
            $parent = PosSale::with('lines')->findOrFail($input->sale_id);
            if (! $parent->isOpen()) {
                throw new RuntimeException("Cannot split a non-open sale (status: {$parent->status}).");
            }
            if (empty($input->splits)) {
                throw new RuntimeException('At least one split row is required.');
            }

            // Validate each line_id belongs to the parent sale
            $parentLineIds = $parent->lines->pluck('id')->all();
            $consumedLines = [];
            $subSales = [];

            foreach ($input->splits as $split) {
                $splitLineIds = $split['line_ids'];
                foreach ($splitLineIds as $lineId) {
                    if (! in_array($lineId, $parentLineIds, true)) {
                        throw new RuntimeException("Line {$lineId} does not belong to parent sale {$parent->id}.");
                    }
                    if (in_array($lineId, $consumedLines, true)) {
                        throw new RuntimeException("Line {$lineId} is already allocated to a previous split.");
                    }
                    $consumedLines[] = $lineId;
                }

                // Generate new sequential number for the sub-sale
                $today = now()->toDateString();
                $count = PosSale::query()
                    ->where('establishment_id', $parent->establishment_id)
                    ->whereDate('created_at', $today)
                    ->withTrashed()
                    ->count() + 1;
                $sequence = str_pad((string) $count, 6, '0', STR_PAD_LEFT);
                $number = sprintf('R-%s-%s', now()->format('Ymd'), $sequence);

                $sub = PosSale::create([
                    'id' => UuidV7::generate(),
                    'establishment_id' => $parent->establishment_id,
                    'number' => $number,
                    'table_id' => $split['target_table_id'] ?? $parent->table_id,
                    'folio_id' => $parent->folio_id,
                    'reservation_id' => $parent->reservation_id,
                    'guest_id' => $parent->guest_id,
                    'guest_name' => $parent->guest_name,
                    'covers' => $parent->covers,
                    'channel' => $parent->channel,
                    'status' => PosSale::STATUS_OPEN,
                    'server_user_id' => $split['target_server_user_id'] ?? $parent->server_user_id,
                    'currency' => $parent->currency,
                    'opened_at' => now(),
                    'notes' => "Split of {$parent->number} ({$input->reason})",
                ]);

                // Move lines to the sub-sale
                foreach ($splitLineIds as $lineId) {
                    PosSaleLine::where('id', $lineId)->update(['sale_id' => $sub->id]);
                }

                $sub->refresh();
                $sub->load('lines');
                $sub->recomputeTotals();

                $this->emit(new PosSaleOpened($sub, $actorUserId));
                $subSales[] = $sub->fresh('lines');
            }

            // Recompute parent
            $parent->refresh();
            $parent->load('lines');
            $parent->recomputeTotals();

            return [
                'parent' => $parent->fresh('lines'),
                'sub_sales' => $subSales,
            ];
        });
    }
}
