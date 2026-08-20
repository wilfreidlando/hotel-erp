<?php

declare(strict_types=1);

namespace App\Domain\Cash\Actions\Inputs;

final readonly class CloseCashSessionInput
{
    public function __construct(
        public string $session_id,
        public string $closing_actual,
        public string|null $notes = null,
        public string|null $idempotency_key = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            session_id: (string) $data['session_id'],
            closing_actual: (string) $data['closing_actual'],
            notes: $data['notes'] ?? null,
            idempotency_key: $data['idempotency_key'] ?? null,
        );
    }
}
