<?php

declare(strict_types=1);

namespace App\Domain\Folio\Actions\Inputs;

final readonly class PostPaymentInput
{
    public function __construct(
        public string $folio_id,
        public string $payment_id,
        public int $amount_cents,
        public string $currency = 'EUR',
        public string $posted_by_user_id,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            folio_id: $data['folio_id'],
            payment_id: $data['payment_id'],
            amount_cents: (int) $data['amount_cents'],
            currency: $data['currency'] ?? 'EUR',
            posted_by_user_id: $data['posted_by_user_id'],
        );
    }
}