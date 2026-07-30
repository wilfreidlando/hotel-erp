<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions\Inputs;

final readonly class CreatePurchaseRequestInput
{
    public function __construct(
        public string $establishment_id,
        public ?string $department_id,
        public array $lines,
        public ?string $justification = null,
        public ?string $due_date = null,
        public string $currency = 'EUR',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            department_id: $data['department_id'] ?? null,
            lines: $data['lines'],
            justification: $data['justification'] ?? null,
            due_date: $data['due_date'] ?? null,
            currency: $data['currency'] ?? 'EUR',
        );
    }
}
