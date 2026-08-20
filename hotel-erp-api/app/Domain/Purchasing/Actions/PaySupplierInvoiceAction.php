<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Support\BaseAction;

final class PaySupplierInvoiceAction extends BaseAction
{
    public function execute(string $invoiceId, string $actorUserId): SupplierInvoice
    {
        return $this->transaction(function () use ($invoiceId, $actorUserId): SupplierInvoice {
            /** @var SupplierInvoice $invoice */
            $invoice = SupplierInvoice::findOrFail($invoiceId);
            if ($invoice->status !== SupplierInvoiceStatus::APPROVED) {
                throw new \RuntimeException(
                    "Cannot pay invoice in status {$invoice->status->value}."
                );
            }
            $invoice->transitionTo(SupplierInvoiceStatus::PAID);
            $invoice->update([
                'paid_by' => $actorUserId,
                'paid_at' => now(),
            ]);

            return $invoice->fresh();
        });
    }
}
