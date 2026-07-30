<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Actions\Inputs\CreatePurchaseOrderInput;
use App\Domain\Purchasing\Enums\PurchaseOrderStatus;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Purchasing\Models\PurchaseOrderLine;
use App\Domain\Purchasing\Models\Supplier;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use App\Support\Sequences\DocumentSequence;
use RuntimeException;

final class CreatePurchaseOrderAction extends BaseAction
{
    public function execute(CreatePurchaseOrderInput $input, string $actorUserId): PurchaseOrder
    {
        return $this->transaction(function () use ($input, $actorUserId): PurchaseOrder {
            /** @var Supplier $supplier */
            $supplier = Supplier::findOrFail($input->supplier_id);
            if ($supplier->establishment_id !== $input->establishment_id) {
                throw new RuntimeException('Supplier does not belong to this establishment.');
            }

            $number = DocumentSequence::next(
                'purchase_order',
                $input->establishment_id,
                'PO-' . now()->format('Ymd') . '-',
                now()->format('Ymd'),
            );

            $order = PurchaseOrder::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $input->establishment_id,
                'supplier_id' => $supplier->id,
                'number' => $number,
                'status' => PurchaseOrderStatus::DRAFT->value,
                'order_date' => $input->order_date,
                'expected_delivery_date' => $input->expected_delivery_date,
                'subtotal' => 0,
                'tax_total' => 0,
                'total' => 0,
                'currency' => $supplier->currency,
                'payment_terms_days' => $supplier->payment_terms_days,
                'delivery_address' => $input->delivery_address,
                'notes' => $input->notes,
                'created_by' => $actorUserId,
            ]);

            $subtotal = 0.0;
            $taxTotal = 0.0;
            foreach ($input->lines as $line) {
                $qty = (float) $line['quantity_ordered'];
                $unit = (float) $line['unit_cost'];
                $taxRate = (float) ($line['tax_rate'] ?? 0);
                $lineTotal = round($qty * $unit, 2);
                $tax = round($lineTotal * $taxRate, 2);
                $subtotal += $lineTotal;
                $taxTotal += $tax;

                PurchaseOrderLine::create([
                    'id' => UuidV7::generate(),
                    'po_id' => $order->id,
                    'stock_item_id' => $line['stock_item_id'] ?? null,
                    'description' => $line['description'],
                    'quantity_ordered' => $qty,
                    'unit' => $line['unit'] ?? 'UNIT',
                    'unit_cost' => $unit,
                    'tax_rate' => $taxRate,
                    'tax_id' => $line['tax_id'] ?? null,
                    'line_total' => $lineTotal,
                ]);
            }

            $order->update([
                'subtotal' => round($subtotal, 2),
                'tax_total' => round($taxTotal, 2),
                'total' => round($subtotal + $taxTotal, 2),
            ]);

            return $order->fresh('lines');
        });
    }
}
