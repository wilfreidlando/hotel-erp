<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Events\PosSaleLineSentToKitchen;
use App\Domain\Pos\Exceptions\InvalidLineTransitionException;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Support\BaseAction;

/**
 * Marks a line as sent to the kitchen. Triggers the KDS display fan-out
 * via the PosSaleLineSentToKitchen event.
 */
final class SendPosLineToKitchenAction extends BaseAction
{
    public function execute(string $lineId, string $actorId): PosSaleLine
    {
        return $this->transaction(function () use ($lineId, $actorId): PosSaleLine {
            /** @var PosSaleLine $line */
            $line = PosSaleLine::findOrFail($lineId);
            $line->transitionTo(PosSaleLine::STATUS_SENT, $actorId);

            // Resolve establishment_id from the parent sale (pos_sale_lines
// doesn't denormalise it — it's reachable via sale_id).
$sale = $line->sale ?? \App\Domain\Pos\Models\PosSale::find($line->sale_id);
$establishmentId = $sale?->establishment_id ?? '';
$this->emit(new PosSaleLineSentToKitchen($line, $line->sale_id, $establishmentId));

            return $line->fresh();
        });
    }
}
