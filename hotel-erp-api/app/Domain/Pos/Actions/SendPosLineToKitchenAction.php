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

            $this->emit(new PosSaleLineSentToKitchen($line, $line->sale_id));

            return $line->fresh();
        });
    }
}
