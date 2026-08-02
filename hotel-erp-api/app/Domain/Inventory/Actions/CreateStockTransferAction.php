<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\CreateStockTransferInput;
use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Enums\StockTransferStatus;
use App\Domain\Inventory\Events\StockTransferCompleted;
use App\Domain\Inventory\Exceptions\StockTransferKindViolationException;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\StockTransferLine;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use App\Support\Sequences\DocumentSequence;
use RuntimeException;

/**
 * ADR-0027 §7 — Creates + completes a stock transfer atomically.
 *
 * On complete:
 *  1. TRANSFER_OUT movement on source warehouse (qty = -quantity)
 *  2. TRANSFER_IN movement on target warehouse (qty = +quantity)
 *  3. Both movements carry the same stock_operation_id prefix to
 *     keep idempotency straightforward.
 */
final class CreateStockTransferAction extends BaseAction
{
    public function __construct(
        private readonly RecordStockMovementAction $recordMovement,
    ) {}

    public function execute(CreateStockTransferInput $input, string $actorUserId): StockTransfer
    {
        return $this->transaction(function () use ($input, $actorUserId): StockTransfer {
            if ($input->source_warehouse_id === $input->target_warehouse_id) {
                throw new RuntimeException('Source and target warehouse must be different.');
            }
            if (empty($input->lines)) {
                throw new RuntimeException('Transfer must have at least one line.');
            }

            // ADR-0027 §3 — Segregation rule: source and target must
            // belong to the same warehouse kind. A bar-bottle cannot
            // be moved into the kitchen warehouse (or vice-versa).
            $source = StockWarehouse::find($input->source_warehouse_id);
            $target = StockWarehouse::find($input->target_warehouse_id);
            if ($source === null || $target === null) {
                throw new RuntimeException('Source or target warehouse not found.');
            }
            if ($source->kind !== $target->kind) {
                throw new StockTransferKindViolationException(
                    $source->kind->value,
                    $target->kind->value,
                );
            }

            // Atomic, race-free reference generation.
            $reference = DocumentSequence::next(
                'stock_transfer',
                $input->establishment_id,
                'TR-' . now()->format('Ymd') . '-',
                now()->format('Ymd'),
            );

            $transfer = StockTransfer::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $input->establishment_id,
                'source_warehouse_id' => $input->source_warehouse_id,
                'target_warehouse_id' => $input->target_warehouse_id,
                'reference' => $reference,
                'status' => StockTransferStatus::COMPLETED->value,
                'requested_by' => $actorUserId,
                'requested_at' => now(),
                'completed_by' => $actorUserId,
                'completed_at' => now(),
                'reason' => $input->reason,
            ]);

            $opBase = $transfer->id;

            foreach ($input->lines as $line) {
                $qty = (float) $line['quantity'];
                if ($qty <= 0) {
                    throw new RuntimeException('Transfer line quantity must be positive.');
                }

                $unitCost = (float) ($line['unit_cost'] ?? 0);
                if ($unitCost === 0) {
                    // Inherit current avg cost from source
                    $level = StockLevel::query()
                        ->where('stock_item_id', $line['stock_item_id'])
                        ->where('warehouse_id', $input->source_warehouse_id)
                        ->first();
                    $unitCost = $level ? (float) $level->average_cost : 0;
                }

                StockTransferLine::create([
                    'id' => UuidV7::generate(),
                    'establishment_id' => $input->establishment_id, // HF1 T7
                    'transfer_id' => $transfer->id,
                    'stock_item_id' => $line['stock_item_id'],
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'lot_reference' => $line['lot_reference'] ?? null,
                ]);

                // TRANSFER_OUT
                $this->recordMovement->execute(new RecordStockMovementInput(
                    establishment_id: $input->establishment_id,
                    stock_item_id: $line['stock_item_id'],
                    warehouse_id: $input->source_warehouse_id,
                    type: StockMovementType::TRANSFER_OUT,
                    quantity: (string) -$qty,
                    unit_cost: (string) $unitCost,
                    source_type: 'stock_transfer',
                    source_id: $transfer->id,
                    reason: $input->reason ?? "Transfer {$reference}",
                    stock_operation_id: UuidV7::generate(), // HF1 T9 — real UUID per line
                    actor_user_id: $actorUserId,
                    lot_reference: $line['lot_reference'] ?? null,
                ));

                // TRANSFER_IN
                $this->recordMovement->execute(new RecordStockMovementInput(
                    establishment_id: $input->establishment_id,
                    stock_item_id: $line['stock_item_id'],
                    warehouse_id: $input->target_warehouse_id,
                    type: StockMovementType::TRANSFER_IN,
                    quantity: (string) $qty,
                    unit_cost: (string) $unitCost,
                    source_type: 'stock_transfer',
                    source_id: $transfer->id,
                    reason: $input->reason ?? "Transfer {$reference}",
                    stock_operation_id: UuidV7::generate(), // HF1 T9 — distinct UUID
                    actor_user_id: $actorUserId,
                    lot_reference: $line['lot_reference'] ?? null,
                ));
            }

            $this->emit(new StockTransferCompleted($transfer, $actorUserId));

            return $transfer->fresh('lines');
        });
    }
}
