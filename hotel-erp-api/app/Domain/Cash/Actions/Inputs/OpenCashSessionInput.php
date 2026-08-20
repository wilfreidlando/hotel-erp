<?php

declare(strict_types=1);

namespace App\Domain\Cash\Actions\Inputs;

final readonly class OpenCashSessionInput
{
    public function __construct(
        public string $establishment_id,
        public string $opening_float,
        public string|null $notes = null,
        public string|null $idempotency_key = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: (string) $data['establishment_id'],
            opening_float: (string) $data['opening_float'],
            notes: $data['notes'] ?? null,
            idempotency_key: $data['idempotency_key'] ?? null,
        );
    }
}
