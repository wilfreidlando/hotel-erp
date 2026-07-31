<?php

declare(strict_types=1);

namespace App\Domain\Folio\Actions\Inputs;

use App\Support\Ids\UuidV7;

final readonly class OpenFolioInput
{
    public function __construct(
        public string $establishment_id,
        public string $reservation_id,
        public string $guest_id,
        public string $currency = 'EUR',
        public string $opened_by_user_id,
        public ?string $idempotency_key = null,
        public bool $created_offline = false,
        public ?string $terminal_id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            reservation_id: $data['reservation_id'],
            guest_id: $data['guest_id'],
            currency: $data['currency'] ?? 'EUR',
            opened_by_user_id: $data['opened_by_user_id'] ?? (string) UuidV7::fresh(),
            idempotency_key: $data['idempotency_key'] ?? null,
            created_offline: (bool) ($data['created_offline'] ?? false),
            terminal_id: $data['terminal_id'] ?? null,
        );
    }
}