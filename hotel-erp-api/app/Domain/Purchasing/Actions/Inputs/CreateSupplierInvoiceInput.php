<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions\Inputs;

final readonly class CreateSupplierInvoiceInput
{
    public function __construct(
        public string $establishment_id,
        public string $supplier_id,
        public ?string $po_id,
        public string $invoice_number,
        public string $invoice_date,
        public string $due_date,
        public string $subtotal,
        public string $tax_total,
        public string $total,
        public string $currency = 'EUR',
        public ?string $notes = null,
        public ?string $document_id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            supplier_id: $data['supplier_id'],
            po_id: $data['po_id'] ?? null,
            invoice_number: $data['invoice_number'],
            invoice_date: $data['invoice_date'],
            due_date: $data['due_date'],
            subtotal: (string) $data['subtotal'],
            tax_total: (string) $data['tax_total'],
            total: (string) $data['total'],
            currency: $data['currency'] ?? 'EUR',
            notes: $data['notes'] ?? null,
            document_id: $data['document_id'] ?? null,
        );
    }
}
