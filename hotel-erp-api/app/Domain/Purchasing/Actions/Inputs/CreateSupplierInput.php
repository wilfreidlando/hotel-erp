<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions\Inputs;

use App\Domain\Purchasing\Exceptions\SupplierDuplicateException;

final readonly class CreateSupplierInput
{
    public function __construct(
        public string $establishment_id,
        public string $code,
        public string $name,
        public ?string $legal_name = null,
        public ?string $tax_id = null,
        public ?string $contact_name = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?array $address = null,
        public int $payment_terms_days = 30,
        public string $currency = 'EUR',
        public string $preferred_language = 'fr',
        public bool $is_active = true,
        public ?string $notes = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            code: $data['code'],
            name: $data['name'],
            legal_name: $data['legal_name'] ?? null,
            tax_id: $data['tax_id'] ?? null,
            contact_name: $data['contact_name'] ?? null,
            email: $data['email'] ?? null,
            phone: $data['phone'] ?? null,
            address: $data['address'] ?? null,
            payment_terms_days: (int) ($data['payment_terms_days'] ?? 30),
            currency: $data['currency'] ?? 'EUR',
            preferred_language: $data['preferred_language'] ?? 'fr',
            is_active: (bool) ($data['is_active'] ?? true),
            notes: $data['notes'] ?? null,
        );
    }
}
