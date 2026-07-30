<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\CreateInventoryCountInput;
use App\Domain\Inventory\Enums\InventoryCountStatus;
use App\Domain\Inventory\Events\InventoryCountStarted;
use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use App\Support\Sequences\DocumentSequence;
use RuntimeException;

/**
 * ADR-0027 — Creates a new inventory count session (status DRAFT).
 * Unique reference per establishment per day.
 */
final class CreateInventoryCountAction extends BaseAction
{
    public function execute(CreateInventoryCountInput $input, string $actorUserId): StockInventoryCount
    {
        return $this->transaction(function () use ($input, $actorUserId): StockInventoryCount {
            $reference = DocumentSequence::next(
                'inventory_count',
                $input->establishment_id,
                'INV-' . now()->format('Ymd') . '-',
                now()->format('Ymd'),
            );

            $session = StockInventoryCount::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $input->establishment_id,
                'warehouse_id' => $input->warehouse_id,
                'reference' => $reference,
                'status' => InventoryCountStatus::IN_PROGRESS->value,
                'started_by' => $actorUserId,
                'started_at' => now(),
                'notes' => $input->notes,
            ]);

            $this->emit(new InventoryCountStarted($session, $actorUserId));

            return $session;
        });
    }
}
