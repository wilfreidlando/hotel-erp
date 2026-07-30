<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions;

use App\Domain\Purchasing\Actions\Inputs\CreateSupplierInvoiceInput;
use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Domain\Purchasing\Events\SupplierInvoiceCreated;
use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use RuntimeException;

final class CreateSupplierInvoiceAction extends BaseAction
{
    public function execute(CreateSupplierInvoiceInput $input, string $actorUserId): SupplierInvoice
    {
        return $this->transaction(function () use ($input, $actorUserId): SupplierInvoice {
            if ((float) $input->total <= 0) {
                throw new RuntimeException('Invoice total must be greater than zero.');
            }

            $invoice = SupplierInvoice::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $input->establishment_id,
                'supplier_id' => $input->supplier_id,
                'po_id' => $input->po_id,
                'invoice_number' => $input->invoice_number,
                'invoice_date' => $input->invoice_date,
                'due_date' => $input->due_date,
                'subtotal' => $input->subtotal,
                'tax_total' => $input->tax_total,
                'total' => $input->total,
                'currency' => $input->currency,
                'status' => SupplierInvoiceStatus::PENDING_MATCH->value,
                'document_id' => $input->document_id,
            ]);

            $this->emit(new SupplierInvoiceCreated($invoice, $actorUserId));

            return $invoice;
        });
    }
}
