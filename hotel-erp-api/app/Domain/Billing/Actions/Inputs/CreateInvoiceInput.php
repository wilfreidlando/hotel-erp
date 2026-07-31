<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions\Inputs;

use App\Domain\Establishment\Models\Establishment;

/**
 * Input DTO for invoice creation.
 *
 * Three invoice scopes (Vol.1 §Module 30):
 *   - GLOBAL       : all lines of the linked folio (full bill)
 *   - ACCOMMODATION : lodging + tourist tax
 *   - F_B           : room-service + restaurant + bar
 *   - EXTRAS       : minibar + laundry + spa + extras
 *
 * `lines` is OPTIONAL — when omitted, the action pulls lines from the
 * source (folio or specific source_type) and snapshots their prices.
 * When provided, it represents a manual invoice with custom line items.
 */
final readonly class CreateInvoiceInput
{
    public function __construct(
        public string $establishment_id,
        public string $customer_id,
        public string $customer_kind,
        public string $customer_name,
        public string|null $customer_address = null,
        public string|null $customer_tax_id = null,
        public string|null $folio_id = null,
        public string|null $reservation_id = null,
        public string $scope = 'GLOBAL',
        public string|null $due_at = null,
        public string|null $city_ledger_account_id = null,
        public string|null $notes = null,
        /** @var array<int, array{source?: string|null, source_id?: string|null, description: string, quantity: float, unit_price: float, tax_rate: float, service_date?: string|null}> */
        public array $lines = [],
        // Sprint B3 — document-number overrides from the caller. The
        // back-office auto-creates the DocumentSequence row on first
        // use; advanced callers (e.g. test fixtures, batch imports)
        // can pass these to override the per-establishment default.
        public ?string $number_prefix = null,
        public ?int $number_padding = null,
        public ?string $number_reset = null,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var Establishment $est */
        $est = $data['establishment'];

        return new self(
            establishment_id: $est->id,
            customer_id: $data['customer_id'],
            customer_kind: $data['customer_kind'],
            customer_name: $data['customer_name'],
            customer_address: $data['customer_address'] ?? null,
            customer_tax_id: $data['customer_tax_id'] ?? null,
            folio_id: $data['folio_id'] ?? null,
            reservation_id: $data['reservation_id'] ?? null,
            scope: $data['scope'] ?? 'GLOBAL',
            due_at: $data['due_at'] ?? null,
            city_ledger_account_id: $data['city_ledger_account_id'] ?? null,
            notes: $data['notes'] ?? null,
            lines: $data['lines'] ?? [],
            number_prefix: $data['number_prefix'] ?? null,
            number_padding: isset($data['number_padding']) ? (int) $data['number_padding'] : null,
            number_reset: $data['number_reset'] ?? null,
        );
    }
}
