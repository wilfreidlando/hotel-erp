<?php

declare(strict_types=1);

namespace App\Domain\Services\Actions\Inputs;

use App\Domain\Establishment\Models\Establishment;

final readonly class CreateSpaBookingInput
{
    public function __construct(
        public string $establishment_id,
        public string $service_id,
        public string $practitioner_id,
        public string|null $resource_id = null,
        public string $guest_id,
        public string|null $guest_name = null,
        public string $scheduled_at,
        public string|null $notes = null,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var Establishment $est */
        $est = $data['establishment'];

        return new self(
            establishment_id: $est->id,
            service_id: $data['service_id'],
            practitioner_id: $data['practitioner_id'],
            resource_id: $data['resource_id'] ?? null,
            guest_id: $data['guest_id'],
            guest_name: $data['guest_name'] ?? null,
            scheduled_at: $data['scheduled_at'],
            notes: $data['notes'] ?? null,
        );
    }
}
