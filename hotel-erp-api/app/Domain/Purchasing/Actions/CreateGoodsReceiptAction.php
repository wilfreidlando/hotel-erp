<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Purchasing\Actions\Inputs\CreateGoodsReceiptInput;
use App\Domain\Purchasing\Enums\GoodsReceiptStatus;
use App\Domain\Purchasing\Enums\PurchaseOrderStatus;
use App\Domain\Purchasing\Events\GoodsReceiptValidated;
use App\Domain\Purchasing\Exceptions\PurchaseOrderImmutableException;
use App\Domain\Purchasing\Models\GoodsReceipt;
use App\Domain\Purchasing\Models\GoodsReceiptLine;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Purchasing\Models\PurchaseOrderLine;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use App\Support\Sequences\DocumentSequence;
use RuntimeException;

/**
 * Creates + validates a goods receipt and writes PURCHASE_RECEIPT
 * movements into Inventory atomically.
 *
 * Per line:
 *  1. Updates purchase_order_lines.quantity_received.
 *  2. If accepted=true → writes +qty movement on the target warehouse.
 *  3. Recomputes PO status (PARTIALLY_RECEIVED | FULLY_RECEIVED).
 */
final class CreateGoodsReceiptAction extends BaseAction
{
    public function __construct(
        private readonly RecordStockMovementAction $recordMovement,
    ) {}

    public function execute(CreateGoodsReceiptInput $input, string $actorUserId): GoodsReceipt
    {
        return $this->transaction(function () use ($input, $actorUserId): GoodsReceipt {
            /** @var PurchaseOrder $po */
            $po = PurchaseOrder::with('lines')->findOrFail($input->po_id);
            if ($po->establishment_id !== $input->establishment_id) {
                throw new RuntimeException('PO does not belong to this establishment.');
            }
            if (! in_array($po->status, [PurchaseOrderStatus::SENT, PurchaseOrderStatus::PARTIALLY_RECEIVED], true)) {
                throw new PurchaseOrderImmutableException(
                    $po->status->value,
                    'receive goods',
                );
            }

            $count = 0;
            $receiptNumber = DocumentSequence::next(
                'goods_receipt',
                $input->establishment_id,
                'GR-'.now()->format('Ymd').'-',
                now()->format('Ymd'),
            );

            $receipt = GoodsReceipt::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $input->establishment_id,
                'po_id' => $po->id,
                'receipt_number' => $receiptNumber,
                'status' => GoodsReceiptStatus::RECEIVED->value,
                'received_by' => $actorUserId,
                'received_at' => now(),
                'delivery_note_ref' => $input->delivery_note_ref,
                'notes' => $input->notes,
                'subtotal' => 0,
                'total' => 0,
            ]);

            $subtotal = 0.0;
            $lineTotals = [];
            foreach ($input->lines as $line) {
                /** @var PurchaseOrderLine $poLine */
                $poLine = PurchaseOrderLine::findOrFail($line['po_line_id']);
                if ($poLine->po_id !== $po->id) {
                    throw new RuntimeException('PO line does not belong to this PO.');
                }
                $qty = (float) $line['quantity_received'];
                $unitCost = (float) $line['unit_cost'];
                $lineTotal = round($qty * $unitCost, 2);
                $accepted = $line['accepted'] ?? true;
                $refused = (float) ($line['refused_qty'] ?? 0);

                $recLine = GoodsReceiptLine::create([
                    'id' => UuidV7::generate(),
                    'receipt_id' => $receipt->id,
                    'po_line_id' => $poLine->id,
                    'stock_item_id' => $poLine->stock_item_id,
                    'warehouse_id' => $line['warehouse_id'],
                    'quantity_received' => $qty,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal,
                    'accepted' => $accepted,
                    'refused_qty' => $refused,
                    'refusal_reason' => $line['refusal_reason'] ?? null,
                    'lot_reference' => $line['lot_reference'] ?? null,
                    'expiry_date' => $line['expiry_date'] ?? null,
                ]);

                if ($accepted && $qty > 0 && $poLine->stock_item_id) {
                    $this->recordMovement->execute(new RecordStockMovementInput(
                        establishment_id: $input->establishment_id,
                        stock_item_id: $poLine->stock_item_id,
                        warehouse_id: $line['warehouse_id'],
                        type: StockMovementType::PURCHASE_RECEIPT,
                        quantity: (string) $qty,
                        unit_cost: (string) $unitCost,
                        source_type: 'purchase_order_receipt',
                        source_id: $receipt->id,
                        reason: "Receipt {$receiptNumber} for PO {$po->number}",
                        stock_operation_id: UuidV7::generate(), // HF1 T9 — real UUID instead of 'gr-{uuid}-{uuid}'
                        actor_user_id: $actorUserId,
                        lot_reference: $line['lot_reference'] ?? null,
                        expiry_date: isset($line['expiry_date']) ? new \DateTimeImmutable($line['expiry_date']) : null,
                    ));
                }

                // Update PO line quantity_received
                $poLine->update([
                    'quantity_received' => (float) $poLine->quantity_received + $qty,
                ]);

                $subtotal += $accepted ? $lineTotal : 0;
                $lineTotals[] = ['line_id' => $recLine->id, 'total' => $lineTotal];
            }

            $receipt->update([
                'subtotal' => round($subtotal, 2),
                'total' => round($subtotal, 2),
            ]);

            // Update PO status
            $po->refresh();
            $po->load('lines');
            $allReceived = $po->lines->every(fn (PurchaseOrderLine $l) => $l->isFullyReceived());
            $someReceived = $po->lines->some(fn (PurchaseOrderLine $l) => (float) $l->quantity_received > 0);
            if ($allReceived) {
                $po->transitionTo(PurchaseOrderStatus::FULLY_RECEIVED);
            } elseif ($someReceived) {
                $po->transitionTo(PurchaseOrderStatus::PARTIALLY_RECEIVED);
            }

            $receipt->transitionTo(GoodsReceiptStatus::VALIDATED);
            $receipt->update([
                'validated_by' => $actorUserId,
                'validated_at' => now(),
            ]);

            $this->emit(new GoodsReceiptValidated($receipt, $actorUserId));

            return $receipt->fresh('lines');
        });
    }
}
