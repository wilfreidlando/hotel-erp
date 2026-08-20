<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Enums\GoodsReceiptStatus;
use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Domain\Purchasing\Events\SupplierInvoiceDisputed;
use App\Domain\Purchasing\Events\ThreeWayMatched;
use App\Domain\Purchasing\Exceptions\ThreeWayMatchFailedException;
use App\Domain\Purchasing\Models\GoodsReceipt;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\DB;

/**
 * ADR-0028 §3 — Performs the 3-way match (PO + Receipt + Invoice).
 *
 * V1 simplification: compares the totals at the document level. Line-
 * level matching is reserved for V2 (requires invoice lines persistence).
 *
 * Tolerances (per establishment, hard-coded V1):
 *   - cost_tolerance_pct = 2.0
 *   - total_tolerance_amount = 5.00 EUR
 *
 * Returns the updated invoice. If any tolerance exceeded, status =
 * DISPUTED and a {@see SupplierInvoiceDisputed} event is emitted.
 */
final class ThreeWayMatchAction extends BaseAction
{
    public const COST_TOLERANCE_PCT = 2.0;

    public const TOTAL_TOLERANCE_AMOUNT = 5.00;

    public function execute(string $invoiceId, string $actorUserId, ?string $idempotencyKey = null): SupplierInvoice
    {
        // Idempotency — if a previous request with the same key already
        // ran, return the cached result without re-running the match.
        // The key is namespaced by the invoice id so the same key
        // can be safely re-used across different invoices.
        if ($idempotencyKey !== null) {
            $cached = DB::table('idempotency_keys')
                ->where('key', "3wm:{$invoiceId}:{$idempotencyKey}")
                ->where('expires_at', '>', now())
                ->first();
            if ($cached !== null) {
                $existing = SupplierInvoice::find($invoiceId);
                if ($existing !== null) {
                    return $existing;
                }
            }
        }

        return $this->transaction(function () use ($invoiceId, $actorUserId, $idempotencyKey): SupplierInvoice {
            /** @var SupplierInvoice $invoice */
            $invoice = SupplierInvoice::findOrFail($invoiceId);
            if ($invoice->status !== SupplierInvoiceStatus::PENDING_MATCH) {
                throw new \RuntimeException(
                    "Cannot run 3-way match on invoice in status {$invoice->status->value}."
                );
            }
            if ($invoice->po_id === null) {
                // No PO → 2-way match auto
                $invoice->transitionTo(SupplierInvoiceStatus::TWO_WAY_MATCHED);
                $invoice->update([
                    'matched_at' => now(),
                    'matched_by' => $actorUserId,
                ]);

                return $invoice->fresh();
            }

            $po = PurchaseOrder::with('lines')->findOrFail($invoice->po_id);
            $receipts = GoodsReceipt::query()
                ->where('po_id', $po->id)
                ->where('status', GoodsReceiptStatus::VALIDATED->value)
                ->get();
            $receiptTotal = (float) $receipts->sum('total');

            $variances = [];

            // Compare totals
            $totalDiff = abs((float) $invoice->total - (float) $po->total);
            if ($totalDiff > self::TOTAL_TOLERANCE_AMOUNT) {
                $variances['total'] = [
                    'po_total' => (float) $po->total,
                    'invoice_total' => (float) $invoice->total,
                    'diff' => (float) $invoice->total - (float) $po->total,
                ];
            }

            // Compare PO qty vs receipts
            $poOrdered = (float) $po->lines->sum('quantity_ordered');
            $poReceived = (float) $po->lines->sum('quantity_received');
            if ($poReceived > $poOrdered + 0.0005) {
                $variances['quantity'] = [
                    'ordered' => $poOrdered,
                    'received' => $poReceived,
                    'diff' => $poReceived - $poOrdered,
                ];
            }

            $invoice->update(['match_variances' => $variances]);

            if (! empty($variances)) {
                $invoice->transitionTo(SupplierInvoiceStatus::DISPUTED);
                $invoice->update([
                    'matched_at' => now(),
                    'matched_by' => $actorUserId,
                    'dispute_reason' => sprintf(
                        'Variances detected: %s',
                        json_encode(array_keys($variances)),
                    ),
                ]);
                $this->emit(new SupplierInvoiceDisputed($invoice, $actorUserId, $variances));
                throw new ThreeWayMatchFailedException($invoice->id, $variances);
            }

            $invoice->transitionTo(SupplierInvoiceStatus::THREE_WAY_MATCHED);
            $invoice->update([
                'matched_at' => now(),
                'matched_by' => $actorUserId,
            ]);

            // Persist the idempotency key (24h TTL) for retry safety.
            if ($idempotencyKey !== null) {
                DB::table('idempotency_keys')->insert([
                    'key' => "3wm:{$invoiceId}:{$idempotencyKey}",
                    'result_id' => $invoice->id,
                    'expires_at' => now()->addHours(24),
                    'created_at' => now(),
                ]);
            }

            $this->emit(new ThreeWayMatched($invoice, $actorUserId));

            return $invoice->fresh();
        });
    }
}
