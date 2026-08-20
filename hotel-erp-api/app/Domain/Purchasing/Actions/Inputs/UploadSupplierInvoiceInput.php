<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions\Inputs;

use Illuminate\Http\UploadedFile;

/**
 * Input du UploadSupplierInvoiceAction.
 *
 * `supplierInvoiceId` est l'ID de la `SupplierInvoice` à laquelle le
 * document est rattaché (le `document_id` de la `supplier_invoices` est
 * mis à jour en fin d'action).
 */
final readonly class UploadSupplierInvoiceInput
{
    public function __construct(
        public string $supplierInvoiceId,
        public string $actorId,
        public UploadedFile $file,
        public ?string $terminalId = null,
    ) {}
}
