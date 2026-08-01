<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions\Inputs;

use App\Domain\Establishment\Models\Establishment;

/**
 * Input DTO for recording a payment.
 *
 * The Payment model is the unified money-movement ledger: every cash
 * in/out goes through it. Exactly one of (folio_id, invoice_id) should
 * be set — validated by the action.
 *
 * `kind` discriminates:
 *   - SETTLEMENT : full settlement of an invoice
 *   - DEPOSIT    : advance payment (booking / check-in guarantee)
 *   - PARTIAL    : partial settlement — invoice stays partially_paid
 *   - REFUND     : money-out (credit-note chain)
 *   - ADJUSTMENT : manual write-up / write-down
 *
 * `idempotency_key` allows the client to safely retry on flaky
 * connections without double-posting the same payment.
 */
final readonly class CreatePaymentInput
{
    public function __construct(
        public string $establishment_id,
        public string $method,
        public string $amount,
        public string $currency,
        public string|null $folio_id = null,
        public string|null $invoice_id = null,
        public string|null $split_invoice_id = null,
        public string $kind = 'SETTLEMENT',
        public string|null $provider_reference = null,
        public string|null $card_brand = null,
        public string|null $card_last4 = null,
        public string|null $idempotency_key = null,
        public string|null $received_by_user_id = null,
        public string|null $notes = null,
    ) {}

    public static function fromArray(array $data): self
    {
        // HOTFIX-CHECKLIST Sprint HF1 T4:
        // Previously expected `$data['establishment']` (object) but the
        // FormRequest sends `$data['establishment_id']` (string). Accept
        // either form so existing call sites don't break.
        $establishmentId = $data['establishment_id']
            ?? (isset($data['establishment']) ? $data['establishment']->id : null);
        if ($establishmentId === null || $establishmentId === '') {
            throw new \InvalidArgumentException('establishment_id is required.');
        }

        return new self(
            establishment_id: (string) $establishmentId,
            method: $data['method'],
            amount: (string) $data['amount'],
            currency: $data['currency'] ?? 'EUR',
            folio_id: $data['folio_id'] ?? null,
            invoice_id: $data['invoice_id'] ?? null,
            split_invoice_id: $data['split_invoice_id'] ?? null,
            kind: $data['kind'] ?? 'SETTLEMENT',
            provider_reference: $data['provider_reference'] ?? null,
            card_brand: $data['card_brand'] ?? null,
            card_last4: $data['card_last4'] ?? null,
            idempotency_key: $data['idempotency_key'] ?? null,
            received_by_user_id: $data['received_by_user_id'] ?? null,
            notes: $data['notes'] ?? null,
        );
    }
}
