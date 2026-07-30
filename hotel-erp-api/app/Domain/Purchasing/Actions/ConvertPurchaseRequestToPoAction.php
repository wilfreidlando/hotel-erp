<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Enums\PurchaseOrderStatus;
use App\Domain\Purchasing\Enums\PurchaseRequestStatus;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Purchasing\Models\PurchaseOrderLine;
use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Purchasing\Models\Supplier;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use App\Support\Sequences\DocumentSequence;
use RuntimeException;

/**
 * Converts an APPROVED PurchaseRequest into a DRAFT PurchaseOrder.
 */
final class ConvertPurchaseRequestToPoAction extends BaseAction
{
    public function execute(string $requestId, string $supplierId, string $actorUserId): PurchaseOrder
    {
        return $this->transaction(function () use ($requestId, $supplierId, $actorUserId): PurchaseOrder {
            /** @var PurchaseRequest $request */
            $request = PurchaseRequest::with('lines')->findOrFail($requestId);
            if ($request->status !== PurchaseRequestStatus::APPROVED) {
                throw new RuntimeException(
                    "Cannot convert request in status {$request->status->value}.",
                );
            }

            /** @var Supplier $supplier */
            $supplier = Supplier::findOrFail($supplierId);
            if ($supplier->establishment_id !== $request->establishment_id) {
                throw new RuntimeException('Supplier does not belong to this establishment.');
            }

            $number = DocumentSequence::next(
                'purchase_order',
                $request->establishment_id,
                'PO-' . now()->format('Ymd') . '-',
                now()->format('Ymd'),
            );

            $order = PurchaseOrder::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $request->establishment_id,
                'supplier_id' => $supplier->id,
                'request_id' => $request->id,
                'number' => $number,
                'status' => PurchaseOrderStatus::DRAFT->value,
                'order_date' => now()->toDateString(),
                'subtotal' => 0,
                'tax_total' => 0,
                'total' => 0,
                'currency' => $supplier->currency,
                'payment_terms_days' => $supplier->payment_terms_days,
                'created_by' => $actorUserId,
            ]);

            $subtotal = 0.0;
            $taxTotal = 0.0;
            foreach ($request->lines as $line) {
                $unit = (float) $line->estimated_unit_cost;
                $qty = (float) $line->quantity;
                $lineTotal = round($qty * $unit, 2);
                $taxRate = 0.0;
                $tax = round($lineTotal * $taxRate, 2);
                $subtotal += $lineTotal;
                $taxTotal += $tax;

                PurchaseOrderLine::create([
                    'id' => UuidV7::generate(),
                    'po_id' => $order->id,
                    'stock_item_id' => $line->stock_item_id,
                    'description' => $line->description,
                    'quantity_ordered' => $qty,
                    'unit' => $line->unit,
                    'unit_cost' => $unit,
                    'tax_rate' => $taxRate,
                    'line_total' => $lineTotal,
                ]);
            }

            $order->update([
                'subtotal' => round($subtotal, 2),
                'tax_total' => round($taxTotal, 2),
                'total' => round($subtotal + $taxTotal, 2),
            ]);

            $request->transitionTo(PurchaseRequestStatus::CONVERTED);
            $request->update(['converted_to_po_id' => $order->id]);

            return $order->fresh('lines');
        });
    }
}
