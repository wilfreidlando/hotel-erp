<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Support\BaseAction;

final class ApproveSupplierInvoiceAction extends BaseAction
{
    public function execute(string $invoiceId, string $actorUserId): SupplierInvoice
    {
        return $this->transaction(function () use ($invoiceId, $actorUserId): SupplierInvoice {
            /** @var SupplierInvoice $invoice */
            $invoice = SupplierInvoice::findOrFail($invoiceId);
            if (! in_array($invoice->status, [
                SupplierInvoiceStatus::THREE_WAY_MATCHED,
                SupplierInvoiceStatus::TWO_WAY_MATCHED,
                SupplierInvoiceStatus::DISPUTED,
            ], true)) {
                throw new \RuntimeException(
                    "Cannot approve invoice in status {$invoice->status->value}."
                );
            }
            $invoice->transitionTo(SupplierInvoiceStatus::APPROVED);
            $invoice->update([
                'approved_by' => $actorUserId,
                'approved_at' => now(),
            ]);

            return $invoice->fresh();
        });
    }
}
